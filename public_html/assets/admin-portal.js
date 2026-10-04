document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
      const message = form.getAttribute('data-confirm') || 'Lanjutkan tindakan ini?';
      if (!window.confirm(message)) event.preventDefault();
    });
  });

  const stemSelect = document.querySelector('#natal_heavenly_stem');
  const branchSelect = document.querySelector('#natal_earthly_branch');
  const pillarInput = document.querySelector('#natal_day_pillar');
  if (stemSelect && branchSelect && pillarInput) {
    const syncPillar = () => {
      const stemOption = stemSelect.options[stemSelect.selectedIndex];
      const polarity = stemOption?.dataset.polarity ?? '';
      const currentBranch = branchSelect.value;
      branchSelect.disabled = polarity === '';
      Array.from(branchSelect.options).forEach((option) => {
        if (option.value === '') return;
        const compatible = option.dataset.polarity === polarity;
        option.hidden = !compatible;
        option.disabled = !compatible;
      });
      if (currentBranch && branchSelect.selectedOptions[0]?.disabled) branchSelect.value = '';
      pillarInput.value = stemSelect.value && branchSelect.value
        ? stemSelect.value + branchSelect.value
        : '';
    };
    stemSelect.addEventListener('change', syncPillar);
    branchSelect.addEventListener('change', syncPillar);
    syncPillar();
  }
});
