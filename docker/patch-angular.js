// Run once by "make init": configures ng serve so it works behind Caddy
// (bind on 0.0.0.0:4200 and accept the public hostname).
const fs = require('fs');

const path = 'frontend/angular.json';
const json = JSON.parse(fs.readFileSync(path, 'utf8'));
const project = json.projects[Object.keys(json.projects)[0]];
const targets = project.architect ?? project.targets;

targets.serve.options = {
  ...(targets.serve.options ?? {}),
  host: '0.0.0.0',
  port: 4200,
  allowedHosts: ['assignment.leaseweb.michaelsarto.com', 'localhost'],
};

fs.writeFileSync(path, JSON.stringify(json, null, 2) + '\n');
console.log('angular.json patched: serve on 0.0.0.0:4200, allowedHosts set');
