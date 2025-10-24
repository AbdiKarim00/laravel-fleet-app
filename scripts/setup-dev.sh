#!/bin/bash

set -e

echo "🚀 Setting up Laravel Fleet Management development environment..."

# Check if Docker is running
if ! docker info > /dev/null 2>&1; then
    echo "❌ Docker is not running. Please start Docker and try again."
    exit 1
fi

# Check if required commands exist
command -v docker-compose >/dev/null 2>&1 || { echo "❌ docker-compose is required but not installed. Aborting." >&2; exit 1; }
command -v pnpm >/dev/null 2>&1 || { echo "❌ pnpm is required but not installed. Aborting." >&2; exit 1; }

# Create necessary directories
echo "📁 Creating necessary directories..."
mkdir -p tests/coverage
mkdir -p tests/results
mkdir -p tests/frontend/coverage
mkdir -p tests/frontend/results
mkdir -p storage/logs
mkdir -p bootstrap/cache

# Copy environment file if it doesn't exist
if [ ! -f .env ]; then
    echo "📄 Creating .env file from .env.example..."
    cp .env.example .env
    echo "⚠️  Please update .env file with your configuration"
fi

# Build and start Docker containers
echo "🐳 Building and starting Docker containers..."
docker-compose build
docker-compose up -d

# Wait for database to be ready
echo "⏳ Waiting for database to be ready..."
sleep 10

# Install PHP dependencies
echo "📦 Installing PHP dependencies..."
docker-compose exec app composer install

# Install Node.js dependencies
echo "📦 Installing Node.js dependencies..."
docker-compose exec app pnpm install

# Generate application key
echo "🔑 Generating application key..."
docker-compose exec app php artisan key:generate

# Run database migrations
echo "🗄️  Running database migrations..."
docker-compose exec app php artisan migrate

# Install Husky hooks
echo "🪝 Installing Git hooks..."
docker-compose exec app pnpm prepare

# Build assets
echo "🎨 Building assets..."
docker-compose exec app pnpm build

# Run initial tests to verify setup
echo "🧪 Running initial tests..."
docker-compose exec app php artisan test --parallel
docker-compose exec app pnpm test --run

echo "✅ Development environment setup complete!"
echo ""
echo "🌐 Application is running at: http://localhost:8000"
echo "📧 MailHog is running at: http://localhost:8025"
echo "🗄️  PostgreSQL is running on: localhost:5432"
echo "🔴 Redis is running on: localhost:6379"
echo ""
echo "📚 Available commands:"
echo "  make help          - Show available make commands"
echo "  make shell         - Access application container"
echo "  make test          - Run all tests"
echo "  make lint          - Run code linting"
echo "  make dev           - Start Vite development server"
echo ""
echo "Happy coding! 🎉"