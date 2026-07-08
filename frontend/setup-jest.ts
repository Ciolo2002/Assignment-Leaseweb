// Copied into frontend/ by "make setup-jest".
// The app runs zoneless (no zone.js dependency), so the test env must match.
import { setupZonelessTestEnv } from 'jest-preset-angular/setup-env/zoneless';

setupZonelessTestEnv();
