# Stage 1: Build binary Rust super ringan & cepat
FROM rust:1.83-slim AS builder

WORKDIR /app
COPY Cargo.toml ./
# Cache dependencies
RUN mkdir src && echo "fn main() {}" > src/main.rs && cargo build --release && rm -rf src

COPY src ./src
RUN touch src/main.rs && cargo build --release

# Stage 2: Runtime minimal + FFmpeg
FROM debian:bookworm-slim

RUN apt-get update && apt-get install -y --no-install-recommends \
    ffmpeg \
    ca-certificates \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

WORKDIR /app
COPY --from=builder /app/target/release/unggah-tik-hd /app/unggah-tik-hd
COPY static ./static

ENV PORT=7860
ENV STORAGE_DIR=/tmp/unggah-tik-hd
EXPOSE 7860

CMD ["/app/unggah-tik-hd"]
