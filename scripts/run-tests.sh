#!/bin/bash

set -e

# Colors for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m' # No Color

# Function to print colored output
print_status() {
    echo -e "${BLUE}[INFO]${NC} $1"
}

print_success() {
    echo -e "${GREEN}[SUCCESS]${NC} $1"
}

print_warning() {
    echo -e "${YELLOW}[WARNING]${NC} $1"
}

print_error() {
    echo -e "${RED}[ERROR]${NC} $1"
}

# Default values
RUN_BACKEND=true
RUN_FRONTEND=true
RUN_COVERAGE=false
RUN_PARALLEL=true
VERBOSE=false

# Parse command line arguments
while [[ $# -gt 0 ]]; do
    case $1 in
        --backend-only)
            RUN_FRONTEND=false
            shift
            ;;
        --frontend-only)
            RUN_BACKEND=false
            shift
            ;;
        --coverage)
            RUN_COVERAGE=true
            shift
            ;;
        --no-parallel)
            RUN_PARALLEL=false
            shift
            ;;
        --verbose)
            VERBOSE=true
            shift
            ;;
        --help)
            echo "Usage: $0 [options]"
            echo "Options:"
            echo "  --backend-only    Run only backend tests"
            echo "  --frontend-only   Run only frontend tests"
            echo "  --coverage        Generate coverage reports"
            echo "  --no-parallel     Disable parallel test execution"
            echo "  --verbose         Enable verbose output"
            echo "  --help           Show this help message"
            exit 0
            ;;
        *)
            print_error "Unknown option: $1"
            exit 1
            ;;
    esac
done

print_status "Starting test suite..."

# Create test directories if they don't exist
mkdir -p tests/coverage tests/results tests/frontend/coverage tests/frontend/results

# Backend tests
if [ "$RUN_BACKEND" = true ]; then
    print_status "Running backend tests..."
    
    if [ "$RUN_PARALLEL" = true ]; then
        PARALLEL_FLAG="--parallel"
    else
        PARALLEL_FLAG=""
    fi
    
    if [ "$VERBOSE" = true ]; then
        VERBOSE_FLAG="--verbose"
    else
        VERBOSE_FLAG=""
    fi
    
    if [ "$RUN_COVERAGE" = true ]; then
        print_status "Running backend tests with coverage..."
        if docker-compose exec app php artisan test $PARALLEL_FLAG $VERBOSE_FLAG --coverage --coverage-html=tests/coverage/html --coverage-clover=tests/coverage/clover.xml; then
            print_success "Backend tests with coverage completed successfully"
        else
            print_error "Backend tests failed"
            exit 1
        fi
    else
        if docker-compose exec app php artisan test $PARALLEL_FLAG $VERBOSE_FLAG; then
            print_success "Backend tests completed successfully"
        else
            print_error "Backend tests failed"
            exit 1
        fi
    fi
fi

# Frontend tests
if [ "$RUN_FRONTEND" = true ]; then
    print_status "Running frontend tests..."
    
    if [ "$RUN_COVERAGE" = true ]; then
        print_status "Running frontend tests with coverage..."
        if docker-compose exec app pnpm test:coverage --run; then
            print_success "Frontend tests with coverage completed successfully"
        else
            print_error "Frontend tests failed"
            exit 1
        fi
    else
        if docker-compose exec app pnpm test --run; then
            print_success "Frontend tests completed successfully"
        else
            print_error "Frontend tests failed"
            exit 1
        fi
    fi
fi

# Type checking
if [ "$RUN_FRONTEND" = true ]; then
    print_status "Running TypeScript type checking..."
    if docker-compose exec app pnpm type-check; then
        print_success "Type checking completed successfully"
    else
        print_error "Type checking failed"
        exit 1
    fi
fi

# Code quality checks
print_status "Running code quality checks..."

# ESLint
if [ "$RUN_FRONTEND" = true ]; then
    print_status "Running ESLint..."
    if docker-compose exec app pnpm lint; then
        print_success "ESLint checks passed"
    else
        print_error "ESLint checks failed"
        exit 1
    fi
fi

# PHP CS Fixer
if [ "$RUN_BACKEND" = true ]; then
    print_status "Running PHP CS Fixer..."
    if docker-compose exec app vendor/bin/php-cs-fixer fix --dry-run --diff; then
        print_success "PHP CS Fixer checks passed"
    else
        print_error "PHP CS Fixer checks failed"
        exit 1
    fi
fi

# Prettier
if [ "$RUN_FRONTEND" = true ]; then
    print_status "Running Prettier..."
    if docker-compose exec app pnpm format:check; then
        print_success "Prettier checks passed"
    else
        print_error "Prettier checks failed"
        exit 1
    fi
fi

print_success "All tests and quality checks completed successfully! 🎉"

# Display coverage information if generated
if [ "$RUN_COVERAGE" = true ]; then
    print_status "Coverage reports generated:"
    if [ "$RUN_BACKEND" = true ]; then
        echo "  Backend: tests/coverage/html/index.html"
    fi
    if [ "$RUN_FRONTEND" = true ]; then
        echo "  Frontend: tests/frontend/coverage/index.html"
    fi
fi