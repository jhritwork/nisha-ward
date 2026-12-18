<style>
    :root {
        --brand-primary: {{ $branding['primary_color'] }};
        --brand-secondary: {{ $branding['secondary_color'] }};
        --brand-accent: {{ $branding['accent_color'] }};
        --brand-on-primary: {{ \App\Support\Brand::foreground($branding['primary_color']) }};
        --brand-on-secondary: {{ \App\Support\Brand::foreground($branding['secondary_color']) }};
    }
</style>
