{{-- System Branding Styles Component --}}
<style type="text/css">
{!! $brandingCSS !!}

{{-- Additional branding-specific styles --}}
.brand-primary { color: var(--color-primary) !important; }
.brand-secondary { color: var(--color-secondary) !important; }
.brand-accent { color: var(--color-accent) !important; }
.brand-success { color: var(--color-success) !important; }
.brand-warning { color: var(--color-warning) !important; }
.brand-error { color: var(--color-error) !important; }

.bg-brand-primary { background-color: var(--color-primary) !important; }
.bg-brand-secondary { background-color: var(--color-secondary) !important; }
.bg-brand-accent { background-color: var(--color-accent) !important; }
.bg-brand-header { background-color: var(--color-header) !important; }
.bg-brand-footer { background-color: var(--color-footer) !important; }

.font-brand-primary { font-family: var(--font-primary) !important; }
.font-brand-heading { font-family: var(--font-heading) !important; }

.text-brand-primary { color: var(--color-primary) !important; }
.text-brand-secondary { color: var(--color-secondary) !important; }
.text-brand-accent { color: var(--color-accent) !important; }

.border-brand-primary { border-color: var(--color-primary) !important; }
.border-brand-secondary { border-color: var(--color-secondary) !important; }

{{-- Button styling with branding --}}
.btn-brand-primary {
    background-color: var(--color-primary);
    border-color: var(--color-primary);
    color: white;
}

.btn-brand-primary:hover {
    background-color: var(--color-accent);
    border-color: var(--color-accent);
}

.btn-brand-secondary {
    background-color: var(--color-secondary);
    border-color: var(--color-secondary);
    color: white;
}

.btn-brand-secondary:hover {
    opacity: 0.9;
}

{{-- Form styling with branding --}}
.form-control:focus {
    border-color: var(--color-primary);
    box-shadow: 0 0 0 0.2rem rgba(var(--color-primary-rgb, 0, 102, 204), 0.25);
}

.form-check-input:checked {
    background-color: var(--color-primary);
    border-color: var(--color-primary);
}

{{-- Navigation styling --}}
.navbar-brand {
    font-family: var(--font-heading);
    color: var(--color-primary) !important;
}

.nav-link.active {
    color: var(--color-primary) !important;
}

{{-- Card styling --}}
.card-header {
    background-color: var(--color-header);
    border-bottom-color: var(--color-border);
}

{{-- Alert styling --}}
.alert-primary {
    background-color: rgba(var(--color-primary-rgb, 0, 102, 204), 0.1);
    border-color: var(--color-primary);
    color: var(--color-primary);
}

{{-- Table styling --}}
.table-striped tbody tr:nth-of-type(odd) {
    background-color: rgba(var(--color-neutral-rgb, 108, 117, 125), 0.05);
}

.table th {
    border-top-color: var(--color-border);
    color: var(--color-secondary);
}

{{-- Custom branding indicator --}}
@if($hasCustomBranding)
.custom-branding-indicator::after {
    content: "●";
    color: var(--color-success);
    margin-left: 0.25rem;
    font-size: 0.8em;
}
@endif

{{-- Responsive font scaling --}}
@media (max-width: 768px) {
    :root {
        --font-size-base: calc(var(--font-size-base) * 0.9);
        --font-size-heading: calc(var(--font-size-heading) * 0.9);
    }
}

{{-- Print styles --}}
@media print {
    .btn-brand-primary,
    .btn-brand-secondary {
        background-color: transparent !important;
        color: var(--color-text) !important;
        border: 1px solid var(--color-border) !important;
    }
    
    .bg-brand-primary,
    .bg-brand-secondary,
    .bg-brand-accent {
        background-color: transparent !important;
        color: var(--color-text) !important;
    }
}
</style>

{{-- Branding metadata for JavaScript access --}}
<script type="application/json" id="branding-config">
{
    "colors": @json($brandingColors),
    "fonts": @json($brandingFonts),
    "hasCustomBranding": @json($hasCustomBranding)
}
</script>