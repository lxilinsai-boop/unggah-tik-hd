use serde::{Deserialize, Serialize};
use std::path::Path;
use tokio::process::Command;

#[derive(Debug, Clone, Copy, Deserialize, Serialize, PartialEq, Eq)]
#[serde(rename_all = "lowercase")]
pub enum Platform {
    Tiktok,
    Instagram,
    Whatsapp,
}

impl Default for Platform {
    fn default() -> Self {
        Self::Tiktok
    }
}

#[derive(Debug, Clone, Deserialize)]
pub struct OptimizeOptions {
    #[serde(default)]
    pub platform: Platform,
    #[serde(default = "default_true")]
    pub no_compress: bool,
    #[serde(default = "default_true")]
    pub upscale: bool,
}

fn default_true() -> bool {
    true
}

#[derive(Debug, Clone, Serialize)]
pub struct VideoInfo {
    pub duration_secs: f64,
    pub duration: String,
    pub resolution: String,
    pub width: u32,
    pub height: u32,
    pub codec: String,
    pub fps: u32,
    pub bitrate: u64,
}

pub async fn probe_video(path: &Path) -> Result<VideoInfo, String> {
    let output = Command::new("ffprobe")
        .args([
            "-v",
            "quiet",
            "-print_format",
            "json",
            "-show_format",
            "-show_streams",
        ])
        .arg(path)
        .output()
        .await
        .map_err(|e| format!("Gagal menjalankan ffprobe: {e}"))?;

    if !output.status.success() {
        return Err(format!(
            "ffprobe error: {}",
            String::from_utf8_lossy(&output.stderr)
        ));
    }

    let json: serde_json::Value = serde_json::from_slice(&output.stdout)
        .map_err(|e| format!("Gagal parse JSON ffprobe: {e}"))?;

    let duration_secs = json["format"]["duration"]
        .as_str()
        .and_then(|s| s.parse::<f64>().ok())
        .unwrap_or(0.0);

    let mut width = 0u32;
    let mut height = 0u32;
    let mut codec = String::new();
    let mut fps = 30u32;
    let mut bitrate = 0u64;

    if let Some(streams) = json["streams"].as_array() {
        for stream in streams {
            if stream["codec_type"].as_str() == Some("video") {
                width = stream["width"].as_u64().unwrap_or(0) as u32;
                height = stream["height"].as_u64().unwrap_or(0) as u32;
                codec = stream["codec_name"].as_str().unwrap_or("").to_string();
                bitrate = stream["bit_rate"]
                    .as_str()
                    .and_then(|s| s.parse::<u64>().ok())
                    .unwrap_or(0);

                if let Some(rfr) = stream["r_frame_rate"].as_str() {
                    if let Some((num_s, den_s)) = rfr.split_once('/') {
                        let num = num_s.parse::<f64>().unwrap_or(0.0);
                        let den = den_s.parse::<f64>().unwrap_or(1.0);
                        if den > 0.0 && num > 0.0 {
                            fps = (num / den).round() as u32;
                        }
                    }
                }
                break;
            }
        }
    }

    if bitrate == 0 {
        bitrate = json["format"]["bit_rate"]
            .as_str()
            .and_then(|s| s.parse::<u64>().ok())
            .unwrap_or(0);
    }

    let mins = (duration_secs / 60.0).floor() as u64;
    let secs = (duration_secs % 60.0).floor() as u64;

    Ok(VideoInfo {
        duration_secs,
        duration: format!("{mins:02}:{secs:02}"),
        resolution: format!("{width}x{height}"),
        width,
        height,
        codec,
        fps,
        bitrate,
    })
}

pub fn calc_target(w: u32, h: u32, target_short_side: u32, upscale: bool) -> (u32, u32) {
    if !upscale || w == 0 || h == 0 {
        // Pastikan dimensi genap untuk yuv420p
        return (w - (w % 2), h - (h % 2));
    }

    let is_portrait = h > w;
    if is_portrait {
        if w >= target_short_side {
            return (w - (w % 2), h - (h % 2));
        }
        let tw = target_short_side;
        let mut th = ((h as f64) * (target_short_side as f64) / (w as f64)).round() as u32;
        th -= th % 2;
        (tw, th)
    } else {
        if h >= target_short_side {
            return (w - (w % 2), h - (h % 2));
        }
        let th = target_short_side;
        let mut tw = ((w as f64) * (target_short_side as f64) / (h as f64)).round() as u32;
        tw -= tw % 2;
        (tw, th)
    }
}

pub async fn optimize_video(
    input: &Path,
    output: &Path,
    info: &VideoInfo,
    opts: &OptimizeOptions,
) -> Result<(u32, u32), String> {
    let target_short = match opts.platform {
        Platform::Tiktok | Platform::Instagram => 1080,
        Platform::Whatsapp => {
            if opts.upscale {
                1080
            } else {
                720
            }
        }
    };

    let (tw, th) = calc_target(info.width, info.height, target_short, opts.upscale);
    let needs_resize = tw != info.width || th != info.height;

    let mut args: Vec<String> = vec![
        "-y".into(),
        "-i".into(),
        input.to_string_lossy().to_string(),
    ];

    match opts.platform {
        Platform::Tiktok => {
            if opts.no_compress && !needs_resize && info.codec == "h264" {
                // Stream copy murni — kualitas 100% asli
                args.extend([
                    "-c".into(),
                    "copy".into(),
                    "-movflags".into(),
                    "+faststart".into(),
                    "-metadata:s:v:0".into(),
                    "handler_name=Lavc60.3.100 libx264".into(),
                    "-metadata:s:a:0".into(),
                    "handler_name=Lavc60.3.100 aac".into(),
                    "-metadata".into(),
                    "comment=".into(),
                    "-metadata".into(),
                    "encoder=".into(),
                ]);
            } else {
                // TikTok HD Optimal: 1080p, bt709, H.264 High@4.1, 12-15 Mbps, AAC 256k 48kHz
                let mut filters = Vec::new();
                if needs_resize {
                    filters.push(format!("scale={tw}:{th}:flags=lanczos"));
                }
                if info.fps > 60 {
                    filters.push("fps=60".into());
                }
                if opts.no_compress {
                    filters.push("unsharp=5:5:0.8:5:5:0.3".into());
                }
                if !filters.is_empty() {
                    args.extend(["-vf".into(), filters.join(",")]);
                }

                let (crf, bv, maxrate, bufsize, preset) = if opts.no_compress {
                    ("18", "12000k", "15000k", "15000k", "veryfast")
                } else {
                    ("21", "8000k", "10000k", "10000k", "fast")
                };

                args.extend([
                    "-c:v".into(),
                    "libx264".into(),
                    "-preset".into(),
                    preset.into(),
                    "-crf".into(),
                    crf.into(),
                    "-b:v".into(),
                    bv.into(),
                    "-maxrate".into(),
                    maxrate.into(),
                    "-bufsize".into(),
                    bufsize.into(),
                    "-profile:v".into(),
                    "high".into(),
                    "-level".into(),
                    "4.1".into(),
                    "-pix_fmt".into(),
                    "yuv420p".into(),
                    "-colorspace".into(),
                    "bt709".into(),
                    "-color_primaries".into(),
                    "bt709".into(),
                    "-color_trc".into(),
                    "bt709".into(),
                    "-c:a".into(),
                    "aac".into(),
                    "-b:a".into(),
                    "256k".into(),
                    "-ar".into(),
                    "48000".into(),
                    "-ac".into(),
                    "2".into(),
                    "-movflags".into(),
                    "+faststart".into(),
                ]);
            }
        }
        Platform::Instagram => {
            // Instagram Reels/Story HD: 1080p, 30fps stabil, 8-10 Mbps (sweet spot anti-blur IG), bt709, AAC 192k
            let mut filters = Vec::new();
            if needs_resize {
                filters.push(format!("scale={tw}:{th}:flags=lanczos"));
            }
            if info.fps > 30 {
                filters.push("fps=30".into());
            }
            filters.push("unsharp=5:5:0.6:5:5:0.2".into());

            args.extend([
                "-vf".into(),
                filters.join(","),
                "-c:v".into(),
                "libx264".into(),
                "-preset".into(),
                "veryfast".into(),
                "-crf".into(),
                "19".into(),
                "-b:v".into(),
                "8000k".into(),
                "-maxrate".into(),
                "10000k".into(),
                "-bufsize".into(),
                "10000k".into(),
                "-profile:v".into(),
                "high".into(),
                "-level".into(),
                "4.0".into(),
                "-pix_fmt".into(),
                "yuv420p".into(),
                "-colorspace".into(),
                "bt709".into(),
                "-color_primaries".into(),
                "bt709".into(),
                "-color_trc".into(),
                "bt709".into(),
                "-c:a".into(),
                "aac".into(),
                "-b:a".into(),
                "192k".into(),
                "-ar".into(),
                "48000".into(),
                "-ac".into(),
                "2".into(),
                "-movflags".into(),
                "+faststart".into(),
            ]);
        }
        Platform::Whatsapp => {
            // WhatsApp Status / HD Video: otomatis <= 9.4 MB (aman di bawah batas 10 MB Status WA)
            let dur = if info.duration_secs > 0.0 {
                info.duration_secs
            } else {
                30.0
            };
            let target_bytes = 9.4 * 1024.0 * 1024.0;
            let audio_kbps: u32 = if dur <= 30.0 { 128 } else { 96 };
            let total_kbps = (target_bytes * 8.0) / 1000.0 / dur;
            let video_kbps = ((total_kbps - audio_kbps as f64).floor() as i64)
                .clamp(400, 4500) as u32;
            let maxrate_kbps = ((video_kbps as f64) * 1.1).round() as u32;
            let bufsize_kbps = ((video_kbps as f64) * 1.5).round() as u32;

            let mut filters = Vec::new();
            if needs_resize {
                filters.push(format!("scale={tw}:{th}:flags=lanczos"));
            }
            if info.fps > 30 {
                filters.push("fps=30".into());
            }
            filters.push("unsharp=5:5:0.5:5:5:0.2".into());

            args.extend([
                "-vf".into(),
                filters.join(","),
                "-c:v".into(),
                "libx264".into(),
                "-preset".into(),
                "veryfast".into(),
                "-b:v".into(),
                format!("{video_kbps}k"),
                "-maxrate".into(),
                format!("{maxrate_kbps}k"),
                "-bufsize".into(),
                format!("{bufsize_kbps}k"),
                "-profile:v".into(),
                "high".into(),
                "-level".into(),
                "4.0".into(),
                "-pix_fmt".into(),
                "yuv420p".into(),
                "-colorspace".into(),
                "bt709".into(),
                "-color_primaries".into(),
                "bt709".into(),
                "-color_trc".into(),
                "bt709".into(),
                "-c:a".into(),
                "aac".into(),
                "-b:a".into(),
                format!("{audio_kbps}k"),
                "-ar".into(),
                "44100".into(),
                "-ac".into(),
                "2".into(),
                "-movflags".into(),
                "+faststart".into(),
            ]);
        }
    }

    args.push(output.to_string_lossy().to_string());

    let res = Command::new("ffmpeg")
        .args(&args)
        .output()
        .await
        .map_err(|e| format!("Gagal menjalankan ffmpeg: {e}"))?;

    if !res.status.success() {
        let stderr = String::from_utf8_lossy(&res.stderr);
        let tail: Vec<&str> = stderr.lines().rev().take(8).collect();
        return Err(format!(
            "FFmpeg gagal: {}",
            tail.into_iter().rev().collect::<Vec<_>>().join("\n")
        ));
    }

    Ok((tw, th))
}
