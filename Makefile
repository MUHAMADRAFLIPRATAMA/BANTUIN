.PHONY: install migrate seed test lint analyse audit serve worker scheduler docs

install:
	composer install
	cp -n .env.example .env || true
	php artisan key:generate

migrate:
	php artisan migrate --force

seed:
	php artisan db:seed --force

test:
	php artisan test

lint:
	./vendor/bin/pint

analyse:
	./vendor/bin/phpstan analyse --memory-limit=1G

audit:
	composer audit

serve:
	php artisan serve --host=0.0.0.0 --port=8000

worker:
	php artisan queue:work --tries=3

scheduler:
	php artisan schedule:work

docs:
	php artisan docs:traceability
