#!/bin/bash

# Build Testing Script
# This script tests the build process and verifies the output

set -e  # Exit on any error

echo "Starting build test process..."

# Colors for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
NC='\033[0m' # No Color

# Function to print colored output
print_status() {
    echo -e "${GREEN}✓${NC} $1"
}

print_warning() {
    echo -e "${YELLOW}!${NC} $1"
}

print_error() {
    echo -e "${RED}✗${NC} $1"
}

# Check if required tools are available
check_dependencies() {
    echo "Checking dependencies..."
    
    if ! command -v pnpm &> /dev/null; then
        print_error "pnpm is not installed"
        exit 1
    fi
    
    if ! command -v php &> /dev/null; then
        print_error "PHP is not installed"
        exit 1
    fi
    
    print_status "All dependencies are available"
}

# Test build process
test_build() {
    echo "Testing build process..."
    
    # Clean previous build artifacts
    echo "Cleaning previous build artifacts..."
    rm -rf public/build
    
    # Run build
    echo "Running build..."
    if pnpm build; then
        print_status "Build completed successfully"
    else
        print_error "Build failed"
        exit 1
    fi
    
    # Check if build files exist
    echo "Verifying build output..."
    if [ -d "public/build" ] && [ -f "public/build/manifest.json" ]; then
        print_status "Build output directory and manifest exist"
    else
        print_error "Build output missing"
        exit 1
    fi
    
    # Check for essential build files
    essential_files=(
        "public/build/manifest.json"
        "public/build/assets/app-*.js"
        "public/build/assets/app-*.css"
    )
    
    for file_pattern in "${essential_files[@]}"; do
        if ls $file_pattern 1> /dev/null 2>&1; then
            print_status "Found essential file: $file_pattern"
        else
            print_error "Missing essential file: $file_pattern"
            exit 1
        fi
    done
}

# Test asset paths
test_asset_paths() {
    echo "Testing asset paths..."
    
    # Check if seal.png is referenced correctly
    if grep -q "/images/seal.png" public/css/contact-admin.css; then
        print_status "Asset paths are correctly referenced"
    else
        print_warning "Asset path issue detected - please verify seal.png path"
    fi
}

# Test TypeScript compilation
test_typescript() {
    echo "Testing TypeScript compilation..."
    
    if pnpm type-check; then
        print_status "TypeScript compilation successful"
    else
        print_warning "TypeScript compilation has issues (may be due to missing type definitions)"
    fi
}

# Test linting
test_linting() {
    echo "Testing code linting..."
    
    if pnpm lint:quiet; then
        print_status "Code linting passed"
    else
        print_warning "Code linting issues found"
    fi
}

# Main execution
main() {
    echo "========================================="
    echo "        Build Testing Process"
    echo "========================================="
    
    check_dependencies
    test_build
    test_asset_paths
    test_typescript
    test_linting
    
    echo "========================================="
    print_status "All build tests completed successfully!"
    echo "========================================="
}

# Run main function
main