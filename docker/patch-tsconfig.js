// Run by "make setup-jest": switches test typings from jasmine to jest.
// String replace (not JSON.parse) because Angular tsconfigs may contain comments.
const fs = require('fs');

const path = 'frontend/tsconfig.spec.json';
let src = fs.readFileSync(path, 'utf8');

if (src.includes('"jasmine"')) {
  src = src.replace('"jasmine"', '"jest"');
  fs.writeFileSync(path, src);
  console.log('tsconfig.spec.json: types jasmine -> jest');
} else if (src.includes('"jest"')) {
  console.log('tsconfig.spec.json already uses jest');
} else {
  console.warn('WARNING: could not find "jasmine" in tsconfig.spec.json - add "jest" to compilerOptions.types manually');
}
