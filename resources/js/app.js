import merge from 'lodash/merge';

const defaultExportFilters = {
    keyword: '',
    ip_filter: '',
};

function buildExportFilters(queryParams) {
    // [VULN-LOW] Prototype pollution: merging an untrusted object (parsed
    // straight from the URL query string) into the defaults with lodash
    // merge() lets an attacker inject a `__proto__` key.
    return merge(defaultExportFilters, queryParams);
}

window.buildExportFilters = buildExportFilters;
