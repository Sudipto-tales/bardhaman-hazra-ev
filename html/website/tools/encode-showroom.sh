#!/usr/bin/env bash
# Encode a showroom walkthrough for scroll-scrubbing (showroom.html hero).
#
#   tools/encode-showroom.sh path/to/walkthrough.mov [start_sec] [duration_sec]
#
# Scrubbing seeks backwards and forwards on every scroll tick, so the file needs
# a keyframe on (almost) every frame — a normal web encode has one every few
# seconds and stutters badly in reverse. Audio is dropped, moov atom moved to
# the front so metadata arrives first. Writes:
#   assets/showroom/showroom-hero.mp4      1920w, desktop
#   assets/showroom/showroom-hero-sm.mp4    960w, phones / tablets
#   assets/showroom/showroom-poster.webp   first frame, shown until the video can seek
set -euo pipefail
IN=${1:?usage: encode-showroom.sh input [start] [duration]}
SS=${2:-0}; T=${3:-12}
OUT=$(cd "$(dirname "$0")/.." && pwd)/assets/showroom; mkdir -p "$OUT"
enc() { # width crf gop out
  ffmpeg -y -v error -ss "$SS" -t "$T" -i "$IN" -an \
    -vf "scale=$1:-2:flags=lanczos,fps=24,format=yuv420p" \
    -c:v libx264 -preset slow -crf "$2" -g "$3" -keyint_min "$3" -sc_threshold 0 -bf 0 \
    -profile:v high -movflags +faststart "$4"
}
enc 1920 23 4 "$OUT/showroom-hero.mp4"
enc 960  26 4 "$OUT/showroom-hero-sm.mp4"
ffmpeg -y -v error -ss "$SS" -i "$IN" -frames:v 1 -vf "scale=1920:-2" -q:v 80 "$OUT/showroom-poster.webp"
ls -lh "$OUT"/showroom-hero*.mp4 "$OUT/showroom-poster.webp"
