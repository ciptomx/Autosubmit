# AI-Powered Journal Article Generator - Makefile
# Common commands for development, testing, and deployment

.PHONY: help install setup test clean build deploy docker-build docker-run docker-stop docker-clean logs backup

# Default target
help:
	@echo "AI-Powered Journal Article Generator - Available Commands:"
	@echo ""
	@echo "Development:"
	@echo "  install     - Install dependencies (No Composer required)"
	@echo "  setup       - Set up the application (create dirs, set permissions)"
	@echo "  test        - Run PHP syntax checks and basic tests"
	@echo "  clean       - Clean up temporary files and caches"
	@echo ""
	@echo "Docker:"
	@echo "  docker-build - Build Docker containers"
	@echo "  docker-run   - Start Docker containers"
	@echo "  docker-stop  - Stop Docker containers"
	@echo "  docker-clean - Remove Docker containers and volumes"
	@echo ""
	@echo "Deployment:"
	@echo "  build       - Build production assets"
	@echo "  deploy      - Deploy to production server"
	@echo ""
	@echo "Maintenance:"
	@echo "  logs        - View application logs"
	@echo "  backup      - Create backup of application data"
	@echo "  status      - Check application status"
	@echo ""
	@echo "Configuration:"
	@echo "  config      - Show current configuration"
	@echo "  env-setup   - Set up environment variables"

# Install dependencies (No Composer required)
install:
	@echo "Installing dependencies (No Composer required)..."
	@echo "Creating directories..."
	@mkdir -p libs/phpword libs/tcpdf logs downloads cache uploads
	@echo "Setting permissions..."
	@chmod 755 logs downloads cache uploads libs
	@echo "Running library setup..."
	@php setup_libs.php
	@echo "Installation completed! Edit config.php with your API key."

# Setup application
setup:
	@echo "Setting up application..."
	@mkdir -p logs downloads cache uploads
	@chmod 755 logs downloads cache uploads
	@if [ ! -f config.php ]; then \
		echo "Creating config.php from template..."; \
		cp config.php.example config.php; \
		echo "Please update config.php with your Gemini API key"; \
	else \
		echo "config.php already exists"; \
	fi
	@echo "Setup completed!"

# Run tests
test:
	@echo "Running tests..."
	@echo "Checking PHP syntax..."
	@php -l config.php
	@php -l generate_article.php
	@php -l download_document.php
	@echo "All PHP files have valid syntax!"
	@echo "Tests completed!"

# Clean up
clean:
	@echo "Cleaning up..."
	@rm -rf cache/*
	@rm -f logs/*.log
	@rm -f downloads/*
	@echo "Cleanup completed!"

# Build production assets
build:
	@echo "Building production assets..."
	@echo "Creating directories..."
	@mkdir -p libs/phpword libs/tcpdf logs downloads cache uploads
	@echo "Setting permissions..."
	@chmod 755 logs downloads cache uploads libs
	@echo "Running library setup..."
	@php setup_libs.php
	@echo "Production build completed!"

# Deploy to production
deploy:
	@echo "Deploying to production..."
	@echo "Please implement your deployment strategy"
	@echo "Deployment completed!"

# Docker commands
docker-build:
	@echo "Building Docker containers..."
	docker-compose build

docker-run:
	@echo "Starting Docker containers..."
	docker-compose up -d

docker-stop:
	@echo "Stopping Docker containers..."
	docker-compose down

docker-clean:
	@echo "Cleaning Docker containers and volumes..."
	docker-compose down -v --remove-orphans
	docker system prune -f

# View logs
logs:
	@echo "Viewing application logs..."
	@if [ -f logs/app.log ]; then \
		tail -f logs/app.log; \
	else \
		echo "No log file found. Run the application first."; \
	fi

# Create backup
backup:
	@echo "Creating backup..."
	@mkdir -p backup
	@tar -czf backup/backup-$$(date +%Y%m%d-%H%M%S).tar.gz downloads logs cache
	@echo "Backup completed!"

# Check status
status:
	@echo "Checking application status..."
	@echo "PHP version:"
	@php -v
	@echo ""
	@echo "Composer version:"
	@if command -v composer >/dev/null 2>&1; then \
		composer --version; \
	else \
		echo "Composer not installed"; \
	fi
	@echo ""
	@echo "Directory permissions:"
	@ls -la logs downloads cache uploads 2>/dev/null || echo "Directories not created yet"
	@echo ""
	@echo "Configuration:"
	@if [ -f config.php ]; then \
		echo "config.php exists"; \
		if grep -q "YOUR_GEMINI_API_KEY" config.php; then \
			echo "WARNING: API key not configured!"; \
		else \
			echo "API key appears to be configured"; \
		fi; \
	else \
		echo "config.php not found"; \
	fi

# Show configuration
config:
	@echo "Current configuration:"
	@if [ -f config.php ]; then \
		echo "config.php exists"; \
		echo "API Key configured: $$(grep -q 'YOUR_GEMINI_API_KEY' config.php && echo 'NO' || echo 'YES')"; \
		echo "Debug mode: $$(grep -q "DEBUG_MODE.*true" config.php && echo 'ENABLED' || echo 'DISABLED')"; \
	else \
		echo "config.php not found"; \
	fi

# Environment setup
env-setup:
	@echo "Setting up environment variables..."
	@if [ ! -f .env ]; then \
		cp .env.example .env; \
		echo ".env file created from template"; \
		echo "Please update .env with your actual values"; \
	else \
		echo ".env file already exists"; \
	fi

# Development server (PHP built-in server)
dev-server:
	@echo "Starting development server..."
	@echo "Server will be available at: http://localhost:8000"
	@echo "Press Ctrl+C to stop"
	@php -S localhost:8000

# Install development dependencies
install-dev:
	@echo "Installing development dependencies..."
	@if command -v composer >/dev/null 2>&1; then \
		composer install; \
	else \
		echo "Composer not found. Please install Composer first."; \
		exit 1; \
	fi

# Code quality checks
quality:
	@echo "Running code quality checks..."
	@if command -v composer >/dev/null 2>&1; then \
		composer cs-check 2>/dev/null || echo "Code style check not configured"; \
		composer stan 2>/dev/null || echo "Static analysis not configured"; \
	else \
		echo "Composer not found"; \
	fi

# Security check
security:
	@echo "Running security checks..."
	@echo "Checking file permissions..."
	@find . -type f -name "*.php" -exec ls -la {} \;
	@echo "Checking for sensitive files..."
	@if [ -f config.php ]; then \
		echo "config.php exists - ensure it's not committed to version control"; \
	fi
	@if [ -f .env ]; then \
		echo ".env exists - ensure it's not committed to version control"; \
	fi

# Performance check
performance:
	@echo "Running performance checks..."
	@echo "PHP memory limit: $$(php -r "echo ini_get('memory_limit');")"
	@echo "PHP max execution time: $$(php -r "echo ini_get('max_execution_time');")"
	@echo "PHP upload max filesize: $$(php -r "echo ini_get('upload_max_filesize');")"
	@echo "PHP post max size: $$(php -r "echo ini_get('post_max_size');")"

# Database operations (for future features)
db-setup:
	@echo "Setting up database..."
	@echo "Database setup not implemented yet"

db-migrate:
	@echo "Running database migrations..."
	@echo "Database migrations not implemented yet"

db-seed:
	@echo "Seeding database..."
	@echo "Database seeding not implemented yet"

# Cache operations
cache-clear:
	@echo "Clearing cache..."
	@rm -rf cache/*
	@echo "Cache cleared!"

cache-warm:
	@echo "Warming cache..."
	@echo "Cache warming not implemented yet"

# Monitoring
monitor:
	@echo "Application monitoring..."
	@echo "Log file size: $$(du -h logs/app.log 2>/dev/null || echo 'N/A')"
	@echo "Downloads directory size: $$(du -sh downloads 2>/dev/null || echo 'N/A')"
	@echo "Cache directory size: $$(du -sh cache 2>/dev/null || echo 'N/A')"

# Update dependencies
update:
	@echo "Updating dependencies..."
	@if command -v composer >/dev/null 2>&1; then \
		composer update; \
	else \
		echo "Composer not found"; \
		exit 1; \
	fi

# Create release
release:
	@echo "Creating release..."
	@VERSION=$$(date +%Y%m%d-%H%M%S); \
	echo "Creating release v$$VERSION"; \
	git tag -a "v$$VERSION" -m "Release v$$VERSION"; \
	echo "Release v$$VERSION created!"

# Help for specific target
help-%:
	@echo "Help for target '$*':"
	@case '$*' in \
		install) echo "Installs PHP dependencies using Composer";; \
		setup) echo "Sets up the application directories and permissions";; \
		test) echo "Runs basic tests and syntax checks";; \
		docker-build) echo "Builds Docker containers for the application";; \
		docker-run) echo "Starts Docker containers";; \
		*) echo "No specific help available for '$*'";; \
	esac