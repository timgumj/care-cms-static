import { defineEnvVars } from '@sveltejs/kit/env';

export const variables = defineEnvVars({
  CARE_CMS_ORIGIN: { schema: value => value || '' }
});
