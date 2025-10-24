<?php

namespace App\Services;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;

class DocumentationUpdater
{
    private array $documentationPaths = [
        'docs',
        'README.md',
        '.env.example'
    ];

    /**
     * Update application documentation to reflect single-tenant architecture
     */
    public function updateDocumentation(): array
    {
        Log::info('Starting documentation update for single-tenant architecture');

        $updates = [];

        // Update README.md
        $updates['readme'] = $this->updateReadme();

        // Update architecture documentation
        $updates['architecture'] = $this->updateArchitectureDocumentation();

        // Update deployment documentation
        $updates['deployment'] = $this->updateDeploymentDocumentation();

        // Update API documentation
        $updates['api'] = $this->updateApiDocumentation();

        // Update configuration documentation
        $updates['configuration'] = $this->updateConfigurationDocumentation();

        // Create rollback documentation
        $updates['rollback'] = $this->createRollbackDocumentation();

        // Create emergency recovery documentation
        $updates['emergency_recovery'] = $this->createEmergencyRecoveryDocumentation();

        return $updates;
    }

    /**
     * Update README.md file
     */
    private function updateReadme(): array
    {
        $readmePath = base_path('README.md');
        
        if (!File::exists($readmePath)) {
            return ['status' => 'skipped', 'reason' => 'README.md not found'];
        }

        $content = File::get($readmePath);
        
        // Update architecture section
        $newContent = $this->updateReadmeArchitectureSection($content);
        
        // Update installation section
        $newContent = $this->updateReadmeInstallationSection($newContent);
        
        // Update configuration section
        $newContent = $this->updateReadmeConfigurationSection($newContent);

        File::put($readmePath, $newContent);

        return ['status' => 'updated', 'path' => $readmePath];
    }

    /**
     * Update architecture section in README
     */
    private function updateReadmeArchitectureSection(string $content): string
    {
        $architectureSection = "## Architecture

This Fleet Management System uses a **single-tenant architecture** designed for simplicity, performance, and ease of maintenance.

### Key Features
- Global system configuration
- Unified branding system
- Simplified authentication
- Optimized database queries without tenant scoping
- Streamlined user management

";

        // Replace existing architecture section or add it
        if (preg_match('/## Architecture.*?(?=##|\z)/s', $content)) {
            $content = preg_replace('/## Architecture.*?(?=##|\z)/s', $architectureSection, $content);
        } else {
            $content = $architectureSection . "\n" . $content;
        }

        return $content;
    }

    /**
     * Update installation section in README
     */
    private function updateReadmeInstallationSection(string $content): string
    {
        $installationSection = "## Installation

### Requirements
- PHP 8.1 or higher
- MySQL 8.0 or higher
- Node.js 18 or higher
- Composer

### Setup Steps

1. Clone the repository and install dependencies
2. Configure environment variables
3. Run database migrations
4. Seed the database
5. Build frontend assets

";

        // Replace existing installation section or add it
        if (preg_match('/## Installation.*?(?=##|\z)/s', $content)) {
            $content = preg_replace('/## Installation.*?(?=##|\z)/s', $installationSection, $content);
        } else {
            $content = preg_replace('/(## Architecture.*?(?=##|\z))/s', '$1' . $installationSection, $content);
        }

        return $content;
    }

    /**
     * Update configuration section in README
     */
    private function updateReadmeConfigurationSection(string $content): string
    {
        $configSection = "## Configuration

### System Branding
The system supports global branding customization through the admin panel.

### System Configuration
Global system settings can be managed through the admin panel.

";

        // Replace existing configuration section or add it
        if (preg_match('/## Configuration.*?(?=##|\z)/s', $content)) {
            $content = preg_replace('/## Configuration.*?(?=##|\z)/s', $configSection, $content);
        } else {
            $content .= "\n" . $configSection;
        }

        return $content;
    }

    /**
     * Update architecture documentation
     */
    private function updateArchitectureDocumentation(): array
    {
        $docsPath = base_path('docs');
        
        if (!File::isDirectory($docsPath)) {
            File::makeDirectory($docsPath, 0755, true);
        }

        $architectureDoc = $docsPath . '/architecture.md';
        
        $content = "# Fleet Management System Architecture

## Overview

The Fleet Management System has been converted from a multi-tenant to a single-tenant architecture to improve performance, reduce complexity, and accelerate development.

## Architecture Principles

### Single-Tenant Design
- **Global Data**: All data is stored globally without tenant isolation
- **Simplified Queries**: Database queries don't require tenant filtering
- **Unified Branding**: Single global branding configuration
- **Streamlined Authentication**: Standard authentication without tenant context

## Core Components

### Authentication System
- **Standard Laravel Auth**: Uses Laravel's built-in authentication
- **Role-Based Access**: Users have roles with specific permissions
- **Session Management**: Standard session-based authentication

### Branding System
- **Global Configuration**: Single branding configuration for entire system
- **Customizable Elements**: Logo, colors, fonts, themes
- **Export Integration**: Branding applied to exported documents

### Configuration Management
- **Global Settings**: System-wide configuration management
- **Database Storage**: Configurations stored in `system_configurations` table
- **Caching**: Configuration values cached for performance

### Export System
- **Multiple Formats**: PDF, Excel, CSV export support
- **Branded Documents**: Exports include global branding elements
- **Queue Processing**: Large exports processed in background
";
        
        File::put($architectureDoc, $content);

        return ['status' => 'created', 'path' => $architectureDoc];
    }

    /**
     * Update deployment documentation
     */
    private function updateDeploymentDocumentation(): array
    {
        $docsPath = base_path('docs');
        $deploymentDoc = $docsPath . '/deployment.md';
        
        $content = "# Deployment Guide

## Production Deployment

### Server Requirements
- **PHP**: 8.1 or higher with required extensions
- **Database**: MySQL 8.0 or PostgreSQL 13+
- **Web Server**: Nginx or Apache
- **Memory**: Minimum 2GB RAM
- **Storage**: SSD recommended for database

### Environment Configuration

Configure your production environment variables for optimal performance.

### Deployment Steps

Follow the standard Laravel deployment process with additional considerations for the single-tenant architecture.

For complete deployment instructions, see the Laravel documentation.
";
        
        File::put($deploymentDoc, $content);

        return ['status' => 'created', 'path' => $deploymentDoc];
    }

    /**
     * Update API documentation
     */
    private function updateApiDocumentation(): array
    {
        $docsPath = base_path('docs');
        $apiDoc = $docsPath . '/api.md';
        
        $content = "# API Documentation

## Overview

The Fleet Management System provides a RESTful API for managing vehicles, drivers, requests, and system configuration.

## Authentication

The API uses standard Laravel Sanctum authentication.

## Endpoints

### Users
- GET /api/users - List users
- POST /api/users - Create user

### Vehicles
- GET /api/vehicles - List vehicles
- POST /api/vehicles - Create vehicle

### System Configuration
- GET /api/system/configuration - Get configuration
- PUT /api/system/configuration - Update configuration

For complete API documentation, see the full API reference.
";
        
        File::put($apiDoc, $content);

        return ['status' => 'created', 'path' => $apiDoc];
    }

    /**
     * Update configuration documentation
     */
    private function updateConfigurationDocumentation(): array
    {
        $docsPath = base_path('docs');
        $configDoc = $docsPath . '/configuration.md';
        
        $content = "# Configuration Guide

## Environment Configuration

### Required Environment Variables

Configure your application with the necessary environment variables for single-tenant operation.

## System Configuration

### Global Settings
The system uses a global configuration system stored in the `system_configurations` table.

### Branding Configuration
The system supports global branding customization through the `system_branding` table.

For complete configuration options, see the full configuration guide.
";
        
        File::put($configDoc, $content);

        return ['status' => 'created', 'path' => $configDoc];
    }

    /**
     * Create rollback documentation
     */
    private function createRollbackDocumentation(): array
    {
        $docsPath = base_path('docs');
        $rollbackDoc = $docsPath . '/rollback-procedures.md';
        
        $content = "# Rollback Procedures

## Overview

This document outlines the procedures for rolling back the single-tenant conversion if issues are encountered.

## Prerequisites

### Required Backups
Before attempting a rollback, ensure you have:
1. **Database Backup**: Complete database backup before conversion
2. **Code Backup**: Git commit or code backup before conversion
3. **File Backup**: Backup of storage files and uploads
4. **Configuration Backup**: Backup of environment and configuration files

## Rollback Procedures

### Phase 1: Immediate Response
- Stop application traffic
- Assess the situation
- Document issues encountered

### Phase 2: Database Rollback
- Restore database backup
- Verify database restoration

### Phase 3: Code Rollback
- Restore code base
- Restore dependencies
- Restore configuration

For complete rollback procedures, see the full rollback documentation.
";
        
        File::put($rollbackDoc, $content);

        return ['status' => 'created', 'path' => $rollbackDoc];
    }

    /**
     * Create emergency recovery documentation
     */
    private function createEmergencyRecoveryDocumentation(): array
    {
        $docsPath = base_path('docs');
        $emergencyDoc = $docsPath . '/emergency-recovery.md';
        
        $content = "# Emergency Recovery Plan

## Overview

This document provides step-by-step procedures for recovering from critical system failures, data corruption, or security incidents.

## Emergency Response Team

### Primary Contacts
- **System Administrator**: [Name] - [Phone] - [Email]
- **Database Administrator**: [Name] - [Phone] - [Email]
- **Security Officer**: [Name] - [Phone] - [Email]
- **Business Owner**: [Name] - [Phone] - [Email]

## Emergency Procedures

### System Outage Recovery
1. Initial Assessment
2. Service Recovery
3. Application Recovery

### Database Recovery
1. Database Corruption
2. Complete Database Failure
3. Data Recovery from Backup

### Security Incident Response
1. Suspected Breach
2. Security Assessment
3. Security Hardening

For complete emergency recovery procedures, see the full emergency recovery documentation.
";
        
        File::put($emergencyDoc, $content);

        return ['status' => 'created', 'path' => $emergencyDoc];
    }
}