#!/usr/bin/env bash
# Builds video/irnoti-intro.mp4 from images/ (needs ffmpeg + node playwright). Silent slideshow, ~65s.
set -euo pipefail
cd "$(dirname "$0")/.."
T=$(mktemp -d); trap 'rm -rf "$T"' EXIT
node src/build-text-slides.js "$T"
fit(){ ffmpeg -y -loglevel error -i "$1" -vf "scale=1280:720:force_original_aspect_ratio=decrease,pad=1280:720:(ow-iw)/2:(oh-ih)/2:color=0x1f1613" "$2"; }
i=0; : > "$T/list.txt"
add(){ i=$((i+1)); f="$T/s$i.png"; fit "$1" "$f"; printf "file '%s'\nduration %s\n" "$f" "$2" >> "$T/list.txt"; last="$f"; }
add images/video-cover-1280x720.png 5
add "$T/problem.png" 8
add images/gallery-2-1400x900.png 9
add images/gallery-3-1400x900.png 9
add images/gallery-4-1400x900.png 9
add images/gallery-5-1400x900.png 6
add images/gallery-6-1400x900.png 6
add images/gallery-7-setup-1400x900.png 8
add "$T/cta.png" 7
printf "file '%s'\n" "$last" >> "$T/list.txt"
mkdir -p video
ffmpeg -y -loglevel error -f concat -safe 0 -i "$T/list.txt" -vf "fps=30,format=yuv420p" -c:v libx264 -crf 22 -movflags +faststart video/irnoti-intro.mp4
echo done
