/**
 * Deterministic Earthly Branch relations for the natal Four Pillars chart.
 * Kept independent from provider-generated interpretations.
 */
(function (root, factory) {
  'use strict';

  const api = factory();

  if (typeof module === 'object' && module.exports) {
    module.exports = api;
  }

  if (root) {
    root.BaziBranchRelations = api;
  }
}(typeof globalThis !== 'undefined' ? globalThis : this, function () {
  'use strict';

  const CHONG_OPPOSITES = Object.freeze({
    '子': '午', '丑': '未', '寅': '申', '卯': '酉', '辰': '戌', '巳': '亥',
    '午': '子', '未': '丑', '申': '寅', '酉': '卯', '戌': '辰', '亥': '巳',
  });

  const NATAL_PILLAR_ORDER = Object.freeze(['year', 'month', 'day', 'hour']);

  function findNatalChongRelations(pillars) {
    if (!pillars || typeof pillars !== 'object') return [];

    const relations = [];

    for (let leftIndex = 0; leftIndex < NATAL_PILLAR_ORDER.length - 1; leftIndex += 1) {
      const left = NATAL_PILLAR_ORDER[leftIndex];
      const leftBranch = pillars[left]?.branch;
      if (!CHONG_OPPOSITES[leftBranch]) continue;

      for (let rightIndex = leftIndex + 1; rightIndex < NATAL_PILLAR_ORDER.length; rightIndex += 1) {
        const right = NATAL_PILLAR_ORDER[rightIndex];
        const rightBranch = pillars[right]?.branch;

        if (CHONG_OPPOSITES[leftBranch] === rightBranch) {
          relations.push({
            type: 'chong',
            left,
            right,
            leftBranch,
            rightBranch,
          });
        }
      }
    }

    return relations;
  }

  return Object.freeze({
    CHONG_OPPOSITES,
    NATAL_PILLAR_ORDER,
    findNatalChongRelations,
  });
}));
