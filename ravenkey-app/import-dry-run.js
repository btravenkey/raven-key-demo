#!/usr/bin/env node
const fs = require('fs');
const path = require('path');
const { execFileSync } = require('child_process');

const ROOT = path.resolve(__dirname, '..');
const EVID_ROOT = path.join(ROOT, 'ravenkey-autonomous', '05-status', 'evidence-packs');
const DEFAULT_OUT = path.join(
  ROOT,
  'ravenkey-autonomous',
  '05-status',
  'import-dry-run-summary.json'
);

function parseArgs(argv) {
  const args = { out: DEFAULT_OUT };
  for (let i = 2; i < argv.length; i += 1) {
    const token = argv[i];
    if (token === '--out' && argv[i + 1]) {
      args.out = path.resolve(argv[i + 1]);
      i += 1;
    }
  }
  return args;
}

function runDocker(args) {
  return execFileSync('docker', args, {
    cwd: ROOT,
    encoding: 'utf8',
    stdio: ['ignore', 'pipe', 'pipe'],
  }).trim();
}

function listMigrationPacks() {
  if (!fs.existsSync(EVID_ROOT)) {
    return [];
  }
  return fs
    .readdirSync(EVID_ROOT)
    .filter((name) => name.startsWith('migration-'))
    .map((name) => {
      const fullPath = path.join(EVID_ROOT, name);
      return { name, fullPath, mtime: fs.statSync(fullPath).mtimeMs };
    })
    .sort((a, b) => b.mtime - a.mtime);
}

function collectCountsFromParityFallback() {
  const packs = listMigrationPacks();
  for (const pack of packs) {
    const parityPath = path.join(pack.fullPath, 'parity-report.json');
    if (!fs.existsSync(parityPath)) {
      continue;
    }
    const parsed = JSON.parse(fs.readFileSync(parityPath, 'utf8'));
    const source = parsed.source || {};
    const wordpress = {
      posts: Number(source.wordpress_post_records || 0),
      pages: Number(source.wordpress_page_records || 0),
      media: Number(source.wordpress_media_records || 0),
    };
    const omeka = {
      items: Number(source.omeka_item_records || 0),
      itemSets: Number(source.omeka_item_set_records || 0),
      media: Number(source.omeka_media_records || 0),
    };
    const totalRead =
      wordpress.posts + wordpress.pages + wordpress.media +
      omeka.items + omeka.itemSets + omeka.media;
    if (totalRead <= 0) {
      continue;
    }
    return {
      wordpress,
      omeka,
      sourceMode: 'fallback_parity_artifact',
      sourceReference: path.relative(ROOT, parityPath),
    };
  }
  throw new Error('no_migration_parity_fallback_found');
}

function queryWordPress(sql) {
  return Number(
    runDocker([
      'exec',
      'ravenkey-wordpress-dev',
      'wp',
      'db',
      'query',
      sql,
      '--skip-column-names',
      '--allow-root',
      '--path=/var/www/html',
    ])
  );
}

function queryOmeka(sql) {
  return Number(
    runDocker([
      'exec',
      'ravenkey-omeka-db-dev',
      'sh',
      '-lc',
      `mysql -uroot -p"$MYSQL_ROOT_PASSWORD" -N -e "${sql}" "$MYSQL_DATABASE"`,
    ])
  );
}

function collectCounts() {
  try {
    runDocker(['ps']);

    const wordpress = {
      posts: queryWordPress("SELECT COUNT(*) FROM wp_posts WHERE post_type='post';"),
      pages: queryWordPress("SELECT COUNT(*) FROM wp_posts WHERE post_type='page';"),
      media: queryWordPress("SELECT COUNT(*) FROM wp_posts WHERE post_type='attachment';"),
    };

    const omeka = {
      items: queryOmeka('SELECT COUNT(*) FROM item;'),
      itemSets: queryOmeka('SELECT COUNT(*) FROM item_set;'),
      media: queryOmeka('SELECT COUNT(*) FROM media;'),
    };

    return {
      wordpress,
      omeka,
      sourceMode: 'live_docker',
      sourceReference: 'docker://local-runtime',
    };
  } catch (err) {
    const stderr = String(err?.stderr || err?.message || '');
    const dockerAccessDenied = stderr.includes('permission denied') || stderr.includes('docker API');
    if (dockerAccessDenied) {
      return collectCountsFromParityFallback();
    }
    throw err;
  }
}

function buildSummary(counts) {
  const wordpressRead = counts.wordpress.posts + counts.wordpress.pages + counts.wordpress.media;
  const omekaRead = counts.omeka.items + counts.omeka.itemSets + counts.omeka.media;
  const totalRead = wordpressRead + omekaRead;

  return {
    timestamp_utc: new Date().toISOString(),
    mode: 'dry_run',
    service: 'ravenkey-import-cli',
    version: '0.1.0-sprint2',
    source_mode: counts.sourceMode,
    source_reference: counts.sourceReference,
    sources: {
      wordpress: {
        read_counts: counts.wordpress,
        total_read: wordpressRead,
        target_mappings: [
          'post/page title -> ArchiveItem.title',
          'post_content -> ArchiveItem.description',
          'featured image -> Asset',
          'categories/tags -> TaxonomyTerm links',
        ],
      },
      omeka: {
        read_counts: counts.omeka,
        total_read: omekaRead,
        target_mappings: [
          'Item -> ArchiveItem',
          'Item Set -> Collection',
          'Media -> Asset',
          'Value Annotations -> metadata extension map',
        ],
      },
    },
    totals: {
      read: totalRead,
      transform: totalRead,
      write: 0,
    },
    target_write_adapter: {
      status: 'stubbed',
      write_attempted: false,
      notes: [
        'Dry-run only: no writes executed',
        'Next step is binding this summary to Ravenkey app persistence APIs',
      ],
    },
    must_preserve_fields: [
      'title',
      'identifiers',
      'primary dates',
      'rights/license',
      'creator/contributor',
      'original source refs',
      'media checksum',
    ],
  };
}

function main() {
  const args = parseArgs(process.argv);
  const summary = buildSummary(collectCounts());
  fs.mkdirSync(path.dirname(args.out), { recursive: true });
  fs.writeFileSync(args.out, `${JSON.stringify(summary, null, 2)}\n`);
  process.stdout.write(`RAVENKEY_IMPORT_DRY_RUN_WRITTEN ${args.out}\n`);
}

main();
