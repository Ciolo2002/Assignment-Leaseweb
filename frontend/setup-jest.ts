// Copied into frontend/ by "make setup-jest".
// If your app is zoneless, swap for:
//   import { setupZonelessTestEnv } from 'jest-preset-angular/setup-env/zoneless';
//   setupZonelessTestEnv();
import { setupZoneTestEnv } from 'jest-preset-angular/setup-env/zone';

setupZoneTestEnv();
