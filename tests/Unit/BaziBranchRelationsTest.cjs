const test = require('node:test');
const assert = require('node:assert/strict');

const {
  CHONG_OPPOSITES,
  findNatalChongRelations,
} = require('../../js/bazi-branch-relations.js');

const POSITION_CASES = [
  ['year', 'month'],
  ['year', 'day'],
  ['year', 'hour'],
  ['month', 'day'],
  ['month', 'hour'],
  ['day', 'hour'],
];

test('lookup Chong memuat enam pasangan Cabang Bumi dua arah', () => {
  assert.deepEqual(CHONG_OPPOSITES, {
    '子': '午', '丑': '未', '寅': '申', '卯': '酉', '辰': '戌', '巳': '亥',
    '午': '子', '未': '丑', '申': '寅', '酉': '卯', '戌': '辰', '亥': '巳',
  });
});

for (const [left, right] of POSITION_CASES) {
  test(`mendeteksi Chong ${left} ↔ ${right}`, () => {
    const pillars = {
      year: { branch: '辰' },
      month: { branch: '巳' },
      day: { branch: '卯' },
      hour: { branch: '丑' },
    };
    pillars[left] = { branch: '子' };
    pillars[right] = { branch: '午' };

    assert.deepEqual(findNatalChongRelations(pillars), [{
      type: 'chong',
      left,
      right,
      leftBranch: '子',
      rightBranch: '午',
    }]);
  });
}

test('menghasilkan satu relasi per pasangan tanpa duplikasi arah', () => {
  const relations = findNatalChongRelations({
    year: { branch: '子' },
    month: { branch: '午' },
    day: { branch: '寅' },
    hour: { branch: '申' },
  });

  assert.deepEqual(relations, [
    { type: 'chong', left: 'year', right: 'month', leftBranch: '子', rightBranch: '午' },
    { type: 'chong', left: 'day', right: 'hour', leftBranch: '寅', rightBranch: '申' },
  ]);
});

test('satu pilar dapat Chong dengan lebih dari satu pilar lain', () => {
  const relations = findNatalChongRelations({
    year: { branch: '子' },
    month: { branch: '午' },
    day: { branch: '辰' },
    hour: { branch: '午' },
  });

  assert.deepEqual(relations, [
    { type: 'chong', left: 'year', right: 'month', leftBranch: '子', rightBranch: '午' },
    { type: 'chong', left: 'year', right: 'hour', leftBranch: '子', rightBranch: '午' },
  ]);
});

test('mendeteksi pasangan Chong pada arah nilai terbalik', () => {
  assert.deepEqual(findNatalChongRelations({
    year: { branch: '午' },
    month: { branch: '子' },
    day: { branch: '辰' },
    hour: { branch: '巳' },
  }), [{
    type: 'chong',
    left: 'year',
    right: 'month',
    leftBranch: '午',
    rightBranch: '子',
  }]);
});

test('mengembalikan daftar kosong ketika tidak ada Chong', () => {
  assert.deepEqual(findNatalChongRelations({
    year: { branch: '子' },
    month: { branch: '丑' },
    day: { branch: '寅' },
    hour: { branch: '卯' },
  }), []);
});

test('mengabaikan cabang kosong atau tidak dikenal', () => {
  assert.deepEqual(findNatalChongRelations({
    year: { branch: '子' },
    month: { branch: '' },
    day: { branch: '非' },
    hour: { branch: '午' },
  }), [{
    type: 'chong',
    left: 'year',
    right: 'hour',
    leftBranch: '子',
    rightBranch: '午',
  }]);
});
