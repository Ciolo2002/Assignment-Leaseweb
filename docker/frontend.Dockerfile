# Angular frontend — multi-stage.
#   dev  : ng serve on 4200, code mounted from host
#   test : Jest in jsdom (no browser)
#   build: ng build (production)
#   prod : nginx serving the build on port 4200 (same port Caddy expects),
#          only built if "test" succeeded

FROM node AS deps
WORKDIR /app
COPY frontend/package*.json ./
RUN npm ci

# ---------- DEV: code comes from a bind mount ----------
FROM node AS dev
WORKDIR /app
EXPOSE 4200
# host/port/allowedHosts are configured in angular.json by "make init"
CMD ["sh", "-c", "npm install && npm start"]

# ---------- TEST ----------
FROM deps AS test
# Jest runs the unit tests in jsdom, so no browser or display server is needed.
COPY frontend/ ./
RUN npm test

# ---------- BUILD ----------
FROM deps AS build
COPY frontend/ ./
RUN npm run build

# ---------- PROD: only built if TEST succeeded ----------
FROM nginx AS prod
# copying from "test" is what forces tests to pass before prod can build
COPY --from=test /app/package.json /tmp/tests-passed
COPY docker/nginx.conf /etc/nginx/conf.d/default.conf
COPY --from=build /app/dist/frontend/browser /usr/share/nginx/html
EXPOSE 4200
