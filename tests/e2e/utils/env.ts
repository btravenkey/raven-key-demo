import dotenv from 'dotenv';

dotenv.config({ path: process.env.RAVENKEY_ENV_FILE || '.env.dev' });

export const WP_URL = (process.env.WORDPRESS_PUBLIC_URL || 'http://localhost:8090').replace(/\/$/, '');
export const OMEKA_URL = (process.env.OMEKA_PUBLIC_URL || 'http://localhost:8091').replace(/\/$/, '');
export const OMEKA_SITE_SLUG = (process.env.OMEKA_SITE_SLUG || 'archive').replace(/^\//, '').replace(/\/$/, '');
const parseBoolean = (value?: string): boolean => {
  if (!value) {
    return false;
  }
  return ['1', 'true', 'yes', 'on'].includes(value.trim().toLowerCase());
};

export const STRICT_OMEKA_MEDIA_CHECK = parseBoolean(process.env.RAVENKEY_STRICT_OMEKA_MEDIA_CHECK) || parseBoolean(process.env.CI);

export const PROD_HOST_PATTERNS = [
  'www.ravenkey.org',
  'ravenkey.org',
  'archive.ravenkey.org',
  'staging.ravenkey.org',
  'archive-staging.ravenkey.org',
  'dev.ravenkey.org',
  'archive-dev.ravenkey.org',
];

export function isForbiddenExternalLink(href: string): boolean {
  if (!href || href.startsWith('#') || href.startsWith('mailto:') || href.startsWith('tel:') || href.startsWith('javascript:')) {
    return false;
  }
  const lowered = href.toLowerCase();
  if (lowered.startsWith(WP_URL.toLowerCase()) || lowered.startsWith(OMEKA_URL.toLowerCase())) {
    return false;
  }
  return PROD_HOST_PATTERNS.some((host) => lowered.includes(host));
}
