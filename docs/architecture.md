# Fleet Management System Architecture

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
