# Angular frontend — multi-stage.
#   dev  : ng serve on 4200, code mounted from host
#   test : Karma/Jasmine with headless Chromium
#   build: ng build (production)
#   prod : nginx serving the build on port 4200 (same port Caddy expects),
#          only built if "test" succeeded

FROM node:22-bookworm-slim AS deps
WORKDIR /app
COPY frontend/package*.json ./
RUN npm ci

# ---------- DEV: code comes from a bind mount ----------
FROM node:22-bookworm-slim AS dev
WORKDIR /app
EXPOSE 4200
# host/port/allowedHosts are configured in angular.json by "make init"
CMD ["sh", "-c", "npm install && npm start"]

# ---------- TEST ----------
FROM deps AS test
# chromium in a bare container needs: --no-sandbox (runs as root), a
# /etc/machine-id and a system D-Bus daemon (it crashes on startup otherwise)
RUN apt-get update && apt-get install -y --no-install-recommends chromium dbus \
    && dbus-uuidgen > /etc/machine-id \
    && rm -rf /var/lib/apt/lists/* \
    && printf '#!/bin/sh\nexec /usr/bin/chromium --no-sandbox --headless --disable-gpu --disable-dev-shm-usage --disable-software-rasterizer --disable-extensions --disable-crash-reporter --disable-breakpad "$@"\n' \
       > /usr/local/bin/chrome-nosandbox \
    && chmod +x /usr/local/bin/chrome-nosandbox
ENV CHROME_BIN=/usr/local/bin/chrome-nosandbox
COPY frontend/ ./
RUN mkdir -p /run/dbus \
    && dbus-daemon --system --fork \
    && npm test -- --watch=false --browsers=ChromeHeadless

# ---------- BUILD ----------
FROM deps AS build
COPY frontend/ ./
RUN npm run build

# ---------- PROD: only built if TEST succeeded ----------
FROM nginx:alpine AS prod
# copying from "test" is what forces tests to pass before prod can build
COPY --from=test /app/package.json /tmp/tests-passed
COPY docker/nginx.conf /etc/nginx/conf.d/default.conf
COPY --from=build /app/dist/frontend/browser /usr/share/nginx/html
EXPOSE 4200
