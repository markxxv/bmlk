import test from 'node:test';
import assert from 'node:assert/strict';
import { buildSearchIndex, searchProducts } from '../../resources/js/site-search.js';

const index = buildSearchIndex([
    { id: 1, primary: ['Base rosée', 'Pink rubber base', 'Base rosa', 'RB-07'], categories: ['Bases'], description: [] },
    { id: 2, primary: ['Gel rouge', 'Red gel', 'Gel rojo', 'G-12'], categories: ['Gels'], description: [] },
    { id: 3, primary: ['Top brillant', 'Glossy top', 'Brillo'], categories: ['Tops'], description: [] },
]);

test('searches all translations, accents, case, punctuation and spaces', () => {
    for (const query of ['ROSEE', 'pink rubber', 'BASE ROSA', 'rb07', 'rubberbase']) {
        assert.equal(searchProducts(index, query)[0].id, 1, query);
    }
});

test('accepts deletion, substitution and adjacent transposition', () => {
    for (const query of ['rubbr', 'rubbrr', 'rubber bsae']) {
        assert.equal(searchProducts(index, query)[0].id, 1, query);
    }
    assert.equal(searchProducts(index, 'glosys')[0].id, 3);
});

test('requires meaningful terms and preserves numeric identifiers', () => {
    assert.deepEqual(searchProducts(index, 'x'), []);
    assert.deepEqual(searchProducts(index, 'pink unicorn'), []);
    assert.deepEqual(searchProducts(index, 'RB-08'), []);
    assert.equal(searchProducts(index, 'G-12')[0].id, 2);
});
