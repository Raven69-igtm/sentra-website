# Image ringan khusus WebSocket Chat SENTRA (tanpa dependensi Chromium/WA bot)
FROM node:20-alpine

ENV TZ=Asia/Jakarta
WORKDIR /app

RUN npm init -y >/dev/null 2>&1 \
    && npm install --omit=dev --no-audit --no-fund ws@8.21.3 mysql@2.18.1 dotenv@16.6.1

COPY websocket-server.cjs ./websocket-server.cjs

EXPOSE 3021

CMD ["node", "websocket-server.cjs"]
