COMPOSE_DEV  = docker compose -f docker-compose.yml -f docker-compose.dev.yml
COMPOSE_PROD = docker compose -f docker-compose.yml -f docker-compose.prod.yml
UID := $(shell id -u)
GID := $(shell id -g)

.PHONY: help init init-backend init-frontend dev prod test down migrate logs

# docker compose reads variables from .env; create it from the template if missing
.env:
	cp .env.example .env
	@echo ".env created from .env.example - review the values"

help:
	@echo "make init    - scaffold Symfony (backend/) and Angular (frontend/); skips parts already scaffolded"
	@echo "make dev     - start dev mode (hot reload, dev deps)"
	@echo "make prod    - run tests, build prod images, start prod (fails if tests fail)"
	@echo "make test    - run backend + frontend tests only"
	@echo "make migrate - run doctrine migrations inside the backend container"
	@echo "make down    - stop everything"
	@echo "make logs    - tail logs"

# Idempotent scaffolding: safe to re-run, works even if backend/ / frontend/
# already exist (any owner). Each part scaffolds in a temp dir inside the
# container (so "directory not empty" can never happen), copies the result
# out, and chowns everything to your user.
init: init-backend init-frontend
	@echo ""
	@echo "Done. Now: git init && git add . && git commit -m 'initial scaffold'"

init-backend:
	if [ -f "backend/composer.json" ] && [ -d "backend/vendor" ]; then \
		echo "backend/ already scaffolded - skipping"; \
	else \
		docker run --rm -v $(PWD):/repo composer:2 sh -c "\
			composer create-project symfony/skeleton /tmp/skel --no-interaction \
			&& cd /tmp/skel \
			&& composer config extra.symfony.docker false \
			&& composer require symfony/orm-pack --no-interaction \
			&& composer require --dev symfony/test-pack --no-interaction \
			&& mkdir -p tests && cp /repo/docker/SmokeTest.php tests/SmokeTest.php \
			&& mkdir -p /repo/backend && cp -a /tmp/skel/. /repo/backend/ \
			&& chown -R $(UID):$(GID) /repo/backend"; \
	fi

init-frontend:
	@test -f docker/jest.config.js -a -f docker/setup-jest.ts -a -f docker/patch-tsconfig.js \
		|| { echo "ERROR: docker/ is out of date - copy jest.config.js, setup-jest.ts, patch-tsconfig.js into docker/"; exit 1; }
	@if [ -f "frontend/package.json" ] && [ -d "frontend/node_modules" ]; then \
		echo "frontend/ already scaffolded - skipping"; \
	else \
		docker run --rm -v $(PWD):/repo node sh -c "\
			npx -y @angular/cli new frontend --directory /tmp/app --skip-git --defaults \
			&& cd /tmp/app \
			&& cp /repo/docker/jest.config.js jest.config.js \
			&& cp /repo/docker/setup-jest.ts setup-jest.ts \
			&& npm remove karma karma-chrome-launcher karma-coverage karma-jasmine karma-jasmine-html-reporter jasmine-core @types/jasmine \
			&& npm install --save-dev jest jest-preset-angular jest-environment-jsdom @types/jest \
			&& npm pkg set scripts.test=jest \
			&& mkdir -p /repo/frontend && cp -a /tmp/app/. /repo/frontend/ \
			&& chown -R $(UID):$(GID) /repo/frontend" \
		&& docker run --rm -u $(UID):$(GID) -v $(PWD):/repo -w /repo node \
			sh -c "node docker/patch-angular.js && node docker/patch-tsconfig.js"; \
	fi

dev: .env
	$(COMPOSE_DEV) up -d --build

# Tests are baked into the prod image builds (docker/*.Dockerfile, stage "test"):
# if any test fails, the build fails and nothing is started.
prod: .env
	$(COMPOSE_PROD) up -d --build
	@echo "Production up: https://assignment.leaseweb.michaelsarto.com"

test:
	docker build -f docker/backend.Dockerfile --target test .
	docker build -f docker/frontend.Dockerfile --target test .
	@echo "All tests passed."

migrate:
	docker compose exec backend php bin/console doctrine:migrations:migrate --no-interaction

down:
	$(COMPOSE_DEV) down --remove-orphans

logs:
	docker compose logs -f