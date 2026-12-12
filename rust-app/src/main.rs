mod ffmpeg;

use axum::{
    body::Body,
    extract::{DefaultBodyLimit, Multipart, Path, State},
    http::{header, StatusCode},
    response::{Html, IntoResponse, Json, Response},
    routing::{get, post},
    Router,
};
use ffmpeg::{optimize_video, probe_video, OptimizeOptions, Platform, VideoInfo};
use serde::Serialize;
use std::{
    collections::HashMap,
    net::SocketAddr,
    path::PathBuf,
    sync::Arc,
};
use tokio::{fs, sync::RwLock};
use tower_http::{cors::CorsLayer, services::ServeDir};
use uuid::Uuid;

#[derive(Debug, Clone)]
struct VideoRecord {
    id: String,
    original_name: String,
    input_path: PathBuf,
    output_path: Option<PathBuf>,
    original_size: u64,
    optimized_size: Option<u64>,
    info: VideoInfo,
    platform: Option<Platform>,
}

#[derive(Clone)]
struct AppState {
    storage_dir: PathBuf,
    videos: Arc<RwLock<HashMap<String, VideoRecord>>>,
}

#[derive(Serialize)]
struct ApiError {
    success: bool,
    message: String,
}

fn format_bytes(bytes: u64) -> String {
    if bytes < 1024 * 1024 {
        format!("{:.1} KB", bytes as f64 / 1024.0)
    } else {
        format!("{:.2} MB", bytes as f64 / 1024.0 / 1024.0)
    }
}

#[tokio::main]
async fn main() {
    tracing_subscriber::fmt::init();

    let storage_dir = PathBuf::from(
        std::env::var("STORAGE_DIR").unwrap_or_else(|_| "/tmp/unggah-tik-hd".to_string()),
    );
    fs::create_dir_all(&storage_dir)
        .await
        .expect("Gagal membuat folder storage");

    let state = AppState {
        storage_dir,
        videos: Arc::new(RwLock::new(HashMap::new())),
    };

    let app = Router::new()
        .route("/", get(index_handler))
        .route("/api/health", get(health_handler))
        .route("/upload", post(upload_handler))
        .route("/optimize/:id", post(optimize_handler))
        .route("/download/:id", get(download_handler))
        .nest_service("/images", ServeDir::new("static/images"))
        // Izinkan upload video sampai 500 MB
        .layer(DefaultBodyLimit::max(512 * 1024 * 1024))
        .layer(CorsLayer::permissive())
        .with_state(state);

    let port: u16 = std::env::var("PORT")
        .ok()
        .and_then(|p| p.parse().ok())
        .unwrap_or(8080);
    let addr = SocketAddr::from(([0, 0, 0, 0], port));

    tracing::info!("🚀 Unggah Tik HD (Rust Engine) berjalan di http://{addr}");
    let listener = tokio::net::TcpListener::bind(addr).await.unwrap();
    axum::serve(listener, app).await.unwrap();
}

async fn index_handler() -> impl IntoResponse {
    match fs::read_to_string("static/index.html").await {
        Ok(html) => Html(html).into_response(),
        Err(_) => (StatusCode::NOT_FOUND, "static/index.html tidak ditemukan").into_response(),
    }
}

async fn health_handler() -> impl IntoResponse {
    Json(serde_json::json!({
        "status": "ok",
        "engine": "rust-axum-ffmpeg"
    }))
}

async fn upload_handler(
    State(state): State<AppState>,
    mut multipart: Multipart,
) -> Response {
    while let Ok(Some(field)) = multipart.next_field().await {
        if field.name() != Some("video") {
            continue;
        }

        let original_name = field
            .file_name()
            .unwrap_or("video.mp4")
            .to_string();

        let ext = PathBuf::from(&original_name)
            .extension()
            .and_then(|e| e.to_str())
            .unwrap_or("mp4")
            .to_lowercase();

        if !matches!(ext.as_str(), "mp4" | "mov" | "avi" | "mkv" | "webm") {
            return (
                StatusCode::BAD_REQUEST,
                Json(ApiError {
                    success: false,
                    message: "Format video harus .mp4, .mov, .avi, .mkv, atau .webm".into(),
                }),
            )
                .into_response();
        }

        let id = Uuid::new_v4().to_string();
        let input_path = state.storage_dir.join(format!("{id}_input.{ext}"));

        let data = match field.bytes().await {
            Ok(b) => b,
            Err(e) => {
                return (
                    StatusCode::BAD_REQUEST,
                    Json(ApiError {
                        success: false,
                        message: format!("Gagal membaca file upload: {e}"),
                    }),
                )
                    .into_response();
            }
        };

        let original_size = data.len() as u64;
        if let Err(e) = fs::write(&input_path, &data).await {
            return (
                StatusCode::INTERNAL_SERVER_ERROR,
                Json(ApiError {
                    success: false,
                    message: format!("Gagal menyimpan file: {e}"),
                }),
            )
                .into_response();
        }

        let info = probe_video(&input_path).await.unwrap_or(VideoInfo {
            duration_secs: 0.0,
            duration: "00:00".into(),
            resolution: "0x0".into(),
            width: 0,
            height: 0,
            codec: "unknown".into(),
            fps: 30,
            bitrate: 0,
        });

        let record = VideoRecord {
            id: id.clone(),
            original_name: original_name.clone(),
            input_path,
            output_path: None,
            original_size,
            optimized_size: None,
            info: info.clone(),
            platform: None,
        };

        state.videos.write().await.insert(id.clone(), record);

        return Json(serde_json::json!({
            "success": true,
            "video": {
                "id": id,
                "name": original_name,
                "size": format_bytes(original_size),
                "duration": info.duration,
                "resolution": info.resolution,
                "fps": info.fps
            }
        }))
        .into_response();
    }

    (
        StatusCode::BAD_REQUEST,
        Json(ApiError {
            success: false,
            message: "Field 'video' tidak ditemukan".into(),
        }),
    )
        .into_response()
}

async fn optimize_handler(
    State(state): State<AppState>,
    Path(id): Path<String>,
    Json(opts): Json<OptimizeOptions>,
) -> Response {
    let record = {
        let map = state.videos.read().await;
        map.get(&id).cloned()
    };

    let Some(mut record) = record else {
        return (
            StatusCode::NOT_FOUND,
            Json(ApiError {
                success: false,
                message: "Video tidak ditemukan".into(),
            }),
        )
            .into_response();
    };

    let output_path = state.storage_dir.join(format!("{id}_optimized.mp4"));

    match optimize_video(&record.input_path, &output_path, &record.info, &opts).await {
        Ok((tw, th)) => {
            let opt_size = fs::metadata(&output_path)
                .await
                .map(|m| m.len())
                .unwrap_or(0);

            // Hapus file input mentah untuk hemat disk
            let _ = fs::remove_file(&record.input_path).await;

            record.output_path = Some(output_path);
            record.optimized_size = Some(opt_size);
            record.platform = Some(opts.platform);
            record.info.resolution = format!("{tw}x{th}");

            state.videos.write().await.insert(id.clone(), record.clone());

            Json(serde_json::json!({
                "success": true,
                "message": "Video berhasil dioptimalkan!",
                "video": {
                    "id": id,
                    "original_size": format_bytes(record.original_size),
                    "optimized_size": format_bytes(opt_size),
                    "resolution": format!("{tw}x{th}"),
                    "platform": opts.platform
                }
            }))
            .into_response()
        }
        Err(err) => (
            StatusCode::INTERNAL_SERVER_ERROR,
            Json(ApiError {
                success: false,
                message: err,
            }),
        )
            .into_response(),
    }
}

async fn download_handler(
    State(state): State<AppState>,
    Path(id): Path<String>,
) -> Response {
    let record = {
        let map = state.videos.read().await;
        map.get(&id).cloned()
    };

    let Some(record) = record else {
        return (StatusCode::NOT_FOUND, "Video tidak ditemukan").into_response();
    };

    let Some(output_path) = record.output_path else {
        return (StatusCode::BAD_REQUEST, "Video belum dioptimasi").into_response();
    };

    let bytes = match fs::read(&output_path).await {
        Ok(b) => b,
        Err(_) => return (StatusCode::NOT_FOUND, "File hasil tidak ditemukan").into_response(),
    };

    let suffix = match record.platform.unwrap_or(Platform::Tiktok) {
        Platform::Tiktok => "tiktok_hd",
        Platform::Instagram => "instagram_hd",
        Platform::Whatsapp => "whatsapp_hd",
    };

    let stem = PathBuf::from(&record.original_name)
        .file_stem()
        .and_then(|s| s.to_str())
        .unwrap_or("video")
        .to_string();
    let filename = format!("{stem}_{suffix}.mp4");

    Response::builder()
        .status(StatusCode::OK)
        .header(header::CONTENT_TYPE, "video/mp4")
        .header(
            header::CONTENT_DISPOSITION,
            format!("attachment; filename=\"{filename}\""),
        )
        .body(Body::from(bytes))
        .unwrap()
}
