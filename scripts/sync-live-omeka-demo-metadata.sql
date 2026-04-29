-- Copyright (c) 2026 RavenKey LLC. All rights reserved.
-- Use of this source code is governed by the Business Source License 1.1
-- included in the LICENSE file at the root of this repository.
-- Author: RavenKey LLC
DELETE FROM value
WHERE resource_id IN (1, 2, 3, 4)
  AND property_id IN (6, 7, 8, 10, 15);

INSERT INTO value (resource_id, property_id, value_resource_id, value_annotation_id, type, lang, value, uri, is_public) VALUES
  (1, 10, NULL, NULL, 'literal', NULL, 'nulato', NULL, 1),
  (2, 10, NULL, NULL, 'literal', NULL, 'nulato', NULL, 1),
  (2, 8, NULL, NULL, 'literal', NULL, 'Photograph', NULL, 1),
  (2, 7, NULL, NULL, 'literal', NULL, '1950s', NULL, 1),
  (2, 15, NULL, NULL, 'literal', NULL, 'Demo record for RavenKey LLC planning and interface review.', NULL, 1),
  (2, 6, NULL, NULL, 'literal', NULL, 'Nulato families', NULL, 1),
  (3, 10, NULL, NULL, 'literal', NULL, 'nulato', NULL, 1),
  (3, 8, NULL, NULL, 'literal', NULL, 'Oral History', NULL, 1),
  (3, 7, NULL, NULL, 'literal', NULL, '1978', NULL, 1),
  (3, 15, NULL, NULL, 'literal', NULL, 'Demo record for RavenKey LLC planning and interface review.', NULL, 1),
  (3, 6, NULL, NULL, 'literal', NULL, 'Community interview participants', NULL, 1),
  (4, 10, NULL, NULL, 'literal', NULL, 'nulato', NULL, 1),
  (4, 8, NULL, NULL, 'literal', NULL, 'Document', NULL, 1),
  (4, 7, NULL, NULL, 'literal', NULL, '1986', NULL, 1),
  (4, 15, NULL, NULL, 'literal', NULL, 'Demo record for RavenKey LLC planning and interface review.', NULL, 1),
  (4, 6, NULL, NULL, 'literal', NULL, 'Village language working group', NULL, 1);
