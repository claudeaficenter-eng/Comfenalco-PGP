/** Diseño AFICENTER PGP (mismos tokens que dashboard-pgp). Compilar: npm run build */
export default {
  content: [
    './resources/views/**/*.blade.php',
    './app/**/*.php',
  ],
  theme: {
    extend: {
      colors: {
        'primary': '#0B3C61', 'on-primary': '#FFFFFF',
        'accent': '#E88900', 'on-accent': '#111111',
        'accent-container': '#FFF4E5', 'on-accent-container': '#7A4400',
        'surface': '#FFFFFF', 'surface-container-lowest': '#FFFFFF',
        'surface-container-low': '#ECECEE', 'surface-container': '#E2E4E8',
        'on-surface': '#111111', 'on-surface-variant': '#4B5563',
        'outline': '#9CA3AF', 'outline-variant': '#E8E8EB',
        'success': '#16A34A', 'success-container': '#DCFCE7', 'on-success-container': '#166534',
        'warning': '#D97706', 'warning-container': '#FEF3C7', 'on-warning-container': '#92400E',
        'error': '#DC2626', 'error-container': '#FEE2E2', 'on-error-container': '#991B1B',
        'chart-muted': '#E5E7EB',
        'info': '#2563EB', 'info-container': '#EFF6FF', 'on-info-container': '#1E40AF',
        'example': '#7C3AED', 'example-container': '#F5F3FF', 'on-example-container': '#5B21B6',
      },
      borderRadius: { 'sm': '6px', 'DEFAULT': '8px', 'md': '12px', 'lg': '16px', 'xl': '20px', 'full': '9999px' },
      fontFamily: {
        'display': ['"Plus Jakarta Sans"', 'sans-serif'], 'headline': ['"Plus Jakarta Sans"', 'sans-serif'],
        'title': ['"Plus Jakarta Sans"', 'sans-serif'], 'body': ['"Plus Jakarta Sans"', 'sans-serif'],
        'label': ['"Plus Jakarta Sans"', 'sans-serif'], 'mono': ['"Source Code Pro"', 'monospace'],
      },
      fontSize: {
        'display-lg': ['36px', { lineHeight: '42px', letterSpacing: '-0.5px', fontWeight: '600' }],
        'headline-lg': ['24px', { lineHeight: '32px', letterSpacing: '-0.25px', fontWeight: '600' }],
        'headline-md': ['18px', { lineHeight: '26px', letterSpacing: '-0.1px', fontWeight: '600' }],
        'title-md': ['15px', { lineHeight: '22px', fontWeight: '600' }],
        'body-md': ['14px', { lineHeight: '20px', fontWeight: '400' }],
        'body-sm': ['13px', { lineHeight: '18px', fontWeight: '400' }],
        'label-lg': ['14px', { lineHeight: '20px', fontWeight: '500' }],
        'label-md': ['12px', { lineHeight: '16px', letterSpacing: '0.1px', fontWeight: '500' }],
        'label-sm': ['11px', { lineHeight: '14px', letterSpacing: '0.2px', fontWeight: '500' }],
        'mono-sm': ['12px', { lineHeight: '16px', fontWeight: '500' }],
      },
      transitionDuration: { 'state-change': '120ms' },
    },
  },
  plugins: [],
};
