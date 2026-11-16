import { parseBranding } from '@sems/api-client';
import { ndduBrandingJson } from '../../../../packages/api-client/src/testing/fixtures';
import { branding } from '../shared/branding';

branding.value = parseBranding(ndduBrandingJson());
