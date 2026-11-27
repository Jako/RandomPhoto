const fs = require('fs').promises;

// Read package information dynamically from package.json
const packageJson = require('./package.json');
const version = packageJson.version;
const phpversion = packageJson.phpversion;
const modxversion = packageJson.modxversion;
const currentYear = new Date().getFullYear();
const startYear = parseInt(packageJson.startYear) || currentYear;
const yearRange = currentYear > startYear ? `${startYear}-${currentYear}` : `${startYear}`;
const copyrightRegex = new RegExp(`Copyright ${startYear}(-\\d{4})? by`, 'g');
const copyrightReplace = `Copyright ${yearRange} by`;
let versionParts = version.split('-');
let versionNumber = versionParts[0];
let versionRelease = versionParts[1] || 'pl';
let versionFull = versionNumber + '-' + versionRelease;

// Helper: Replace string/regex in a file
async function replaceInFile(filePath, replacements, message = 'file') {
    try {
        let content = await fs.readFile(filePath, 'utf8');
        replacements.forEach(({ search, replace }) => {
            content = content.replace(search, replace);
        });
        await fs.writeFile(filePath, content, 'utf8');
        console.log(`✓ Updated ${message}: ${filePath}`);
    } catch (e) {
        console.warn(`⚠ Error updating ${filePath}`);
    }
}

async function taskBump() {
    console.log(`Bump (with version ${versionFull} and daterange: ${yearRange})...`);
    const classFile = 'core/components/randomphoto/src/RandomPhoto.php';
    await replaceInFile(classFile, [{
        search: copyrightRegex,
        replace: copyrightReplace
    }], 'copyright in');
    await replaceInFile(classFile, [{
        search: /version = '\d+\.\d+\.\d+-?[0-9a-z]*'/ig,
        replace: `version = '${version}'`
    }], 'version in');
    const readmeFiles = [
        'README.md',
        'core/components/randomphoto/docs/readme.md',
    ];
    for (const file of readmeFiles) {
        await replaceInFile(file, [{
            search: /PHP \d+\.\d+(\.\d+)? or later/g,
            replace: 'PHP ' + phpversion + ' or later'
        }], 'requirements in');
    }
    await replaceInFile('zensical.toml', [{
        search: new RegExp(`(?<=&copy; )${startYear}(-\\d{4})?(?= <a )`, 'g'),
        replace: yearRange
    }], 'daterange in');
    await replaceInFile('docs/index.md', [{
        search: /[*-] MODX Revolution \d.\d.*/g,
        replace: '* MODX Revolution ' + modxversion + '+'
    }, {
        search: /[*-] PHP (v)?\d.\d.*/g,
        replace: '* PHP ' + phpversion + '+'
    }], 'requirements in');
    await replaceInFile('core/components/randomphoto/composer.json', [{
        search: /"php": "\d.\d.*?"/g,
        replace: '"php": "' + phpversion + '"'
    }, {
        search: /"php": ">=\d.\d.*?"/g,
        replace: '"php": ">=' + phpversion + '"'
    }, {
        search: /"version": "\d+\.\d+\.\d+-?[0-9a-z]*"/ig,
        replace: `"version": "${version}"`
    }], 'version and requirements in');
    await replaceInFile('_build/gpm.yaml', [{
        search: /^version: .*$/m,
        replace: `version: ${versionFull}`
    }, {
        search: /^(\s+php: )'.*'$/m,
        replace: `$1'>=${phpversion}'`
    }, {
        search: /^(\s+modx: )'.*'$/m,
        replace: `$1'>=${modxversion}'`
    }], 'version and requirements in');
}

async function main() {
    const action = process.argv[2];
    if (!action || action === 'bump') {
        await taskBump();
    } else {
        throw new Error(`Unknown task: ${action}`);
    }
    console.log('Done!');
}

main().catch((e) => {
    console.error(e);
    process.exitCode = 1;
});
