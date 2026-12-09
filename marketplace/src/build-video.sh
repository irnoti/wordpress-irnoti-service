#!/usr/bin/env bash
# Builds video/irnoti-intro.mp4 (1080p, with video/narration-voice.wav) from src/video.html + video/timeline.json. Needs playwright + ffmpeg.
set -euo pipefail
cd "$(dirname "$0")/.."
T=$(mktemp -d); trap 'rm -rf "$T"' EXIT
node src/render-video.js "$T" 24
ffmpeg -y -loglevel error -framerate 24 -i "$T/%05d.jpg" -i video/narration-voice.wav -af "loudnorm=I=-16:TP=-1.5:LRA=11,apad" -c:v libx264 -crf 20 -preset medium -pix_fmt yuv420p -c:a aac -b:a 160k -shortest -movflags +faststart video/irnoti-intro.mp4
echo done
