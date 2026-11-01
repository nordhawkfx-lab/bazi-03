document.addEventListener('DOMContentLoaded', () => {
  document.querySelector('[data-print-page]')?.addEventListener('click', () => window.print());
  const deClientName = document.querySelector('[data-de-client-name]');
  const deClientPrint = document.querySelector('[data-de-client-print]');
  const deClientLine = document.querySelector('[data-de-client-line]');
  if (deClientName && deClientPrint && deClientLine) {
    const syncClientName = () => {
      const name = deClientName.value.trim();
      deClientPrint.textContent = name;
      deClientLine.hidden = name === '';
    };
    deClientName.addEventListener('input', syncClientName);
    window.addEventListener('beforeprint', syncClientName);
    syncClientName();
  }
  document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
      const message = form.getAttribute('data-confirm') || 'Lanjutkan tindakan ini?';
      if (!window.confirm(message)) event.preventDefault();
    });
  });

  const importForm = document.querySelector('[data-json-import-form]');
  const uploadZone = document.querySelector('[data-upload-zone]');
  const jsonFileInput = document.querySelector('[data-json-file]');
  const uploadLabel = document.querySelector('[data-upload-label]');
  const importSubmit = document.querySelector('[data-import-submit]');
  if (importForm && uploadZone && jsonFileInput && uploadLabel) {
    const showSelectedFile = () => {
      const file = jsonFileInput.files?.[0];
      uploadLabel.textContent = file
        ? `${file.name} · ${(file.size / 1024).toFixed(1)} KB`
        : 'Maksimal 1 MB · 1-100 member';
    };
    jsonFileInput.addEventListener('change', showSelectedFile);
    ['dragenter', 'dragover'].forEach((eventName) => {
      uploadZone.addEventListener(eventName, (event) => {
        event.preventDefault();
        uploadZone.classList.add('is-dragging');
      });
    });
    ['dragleave', 'drop'].forEach((eventName) => {
      uploadZone.addEventListener(eventName, () => uploadZone.classList.remove('is-dragging'));
    });
    uploadZone.addEventListener('drop', (event) => {
      event.preventDefault();
      if (event.dataTransfer?.files?.length) {
        jsonFileInput.files = event.dataTransfer.files;
        showSelectedFile();
      }
    });
    importForm.addEventListener('submit', () => {
      if (importSubmit) {
        importSubmit.disabled = true;
        importSubmit.textContent = 'Memvalidasi & mengimpor...';
      }
    });
  }

  const copyJsonButton = document.querySelector('[data-copy-json]');
  const exampleJson = document.querySelector('[data-example-json]');
  copyJsonButton?.addEventListener('click', async () => {
    if (!exampleJson) return;
    try {
      await navigator.clipboard.writeText(exampleJson.textContent || '');
      copyJsonButton.textContent = 'Tersalin';
      window.setTimeout(() => { copyJsonButton.textContent = 'Salin JSON'; }, 1800);
    } catch (_) {
      const selection = window.getSelection();
      const range = document.createRange();
      range.selectNodeContents(exampleJson);
      selection.removeAllRanges();
      selection.addRange(range);
    }
  });

  document.querySelector('[data-download-import-credentials]')?.addEventListener('click', () => {
    const credentials = Array.from(document.querySelectorAll('[data-import-credential]')).map((row) => ({
      name: row.dataset.name || '',
      username: row.dataset.username || '',
      email: row.dataset.email || '',
      password: row.dataset.password || '',
      invitation_status: row.dataset.invitationStatus || 'disabled'
    }));
    const blob = new Blob([JSON.stringify({ generated_at: new Date().toISOString(), credentials }, null, 2)], {
      type: 'application/json'
    });
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.download = 'kredensial-member-baru.json';
    document.body.appendChild(link);
    link.click();
    link.remove();
    URL.revokeObjectURL(url);
  });

  const accessStartInput = document.querySelector('[data-access-start]');
  const accessExpiryOutput = document.querySelector('[data-access-expiry]');
  const accessRetentionInputs = document.querySelectorAll('[data-access-retention]');
  if (accessStartInput && accessExpiryOutput && accessRetentionInputs.length) {
    const formatIndonesianDate = (dateValue) => {
      const [year, month, day] = dateValue.split('-').map(Number);
      return new Intl.DateTimeFormat('id-ID', {
        day: 'numeric', month: 'long', year: 'numeric', timeZone: 'UTC'
      }).format(new Date(Date.UTC(year, month - 1, day)));
    };
    const calculateExpiry = (startValue, months) => {
      const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(startValue || '');
      if (!match || ![6, 12, 24].includes(months)) return '';
      const year = Number(match[1]);
      const month = Number(match[2]);
      const day = Number(match[3]);
      const monthIndex = year * 12 + month - 1 + months;
      const targetYear = Math.floor(monthIndex / 12);
      const targetMonth = monthIndex % 12;
      const lastDay = new Date(Date.UTC(targetYear, targetMonth + 1, 0)).getUTCDate();
      return `${targetYear}-${String(targetMonth + 1).padStart(2, '0')}-${String(Math.min(day, lastDay)).padStart(2, '0')}`;
    };
    const updateAccessExpiry = () => {
      const selectedRetention = document.querySelector('[data-access-retention]:checked');
      const expiry = calculateExpiry(accessStartInput.value, Number(selectedRetention?.value || 0));
      accessExpiryOutput.textContent = expiry
        ? `Akses berakhir ${formatIndonesianDate(expiry)}. Mulai tanggal tersebut member tidak dapat login.`
        : 'Lengkapi start date dan retention untuk melihat tanggal berakhir.';
    };
    accessStartInput.addEventListener('change', updateAccessExpiry);
    accessRetentionInputs.forEach((input) => input.addEventListener('change', updateAccessExpiry));
    updateAccessExpiry();
  }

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

  const kuaBirthDateInput = document.querySelector('#kua_birth_date');
  const kuaBirthTimeInput = document.querySelector('#kua_birth_time');
  const kuaUtcOffsetSelect = document.querySelector('#kua_utc_offset');
  const kuaSexSelect = document.querySelector('#kua_sex');
  const kuaButton = document.querySelector('#calculate_ming_gua');
  const mingGuaSelect = document.querySelector('#ming_gua');
  const kuaStatus = document.querySelector('#ming_gua_calc_status');

  if (kuaBirthDateInput && kuaBirthTimeInput && kuaUtcOffsetSelect && kuaSexSelect && kuaButton && mingGuaSelect) {
    const labels = {
      1: '1 — Kan — Grup Timur',
      2: '2 — Kun — Grup Barat',
      3: '3 — Zhen — Grup Timur',
      4: '4 — Xun — Grup Timur',
      6: '6 — Qian — Grup Barat',
      7: '7 — Dui — Grup Barat',
      8: '8 — Gen — Grup Barat',
      9: '9 — Li — Grup Timur'
    };

    const stems = [
      ['Jia', '甲'],
      ['Yi', '乙'],
      ['Bing', '丙'],
      ['Ding', '丁'],
      ['Wu', '戊'],
      ['Ji', '己'],
      ['Geng', '庚'],
      ['Xin', '辛'],
      ['Ren', '壬'],
      ['Gui', '癸']
    ];
    const branches = [
      ['Zi', '子'],
      ['Chou', '丑'],
      ['Yin', '寅'],
      ['Mao', '卯'],
      ['Chen', '辰'],
      ['Si', '巳'],
      ['Wu', '午'],
      ['Wei', '未'],
      ['Shen', '申'],
      ['You', '酉'],
      ['Xu', '戌'],
      ['Hai', '亥']
    ];
    const dayMs = 86400000;

    const reduceSingleDigit = (value) => {
      let number = Math.abs(parseInt(value, 10) || 0);
      while (number > 9) {
        number = String(number)
          .split('')
          .reduce((sum, digit) => sum + parseInt(digit, 10), 0);
      }
      return number;
    };

    const calculateMingGua = (solarYear, sex) => {
      const digit = reduceSingleDigit(Math.abs(solarYear % 100));
      const modernCentury = solarYear >= 2000;
      let kua = sex === 'F'
        ? reduceSingleDigit(digit + (modernCentury ? 6 : 5))
        : (modernCentury ? 9 : 10) - digit;

      if (kua <= 0) kua += 9;
      kua = reduceSingleDigit(kua);
      if (kua === 5) return sex === 'F' ? 8 : 2;
      return kua;
    };

    const pad = (value) => String(value).padStart(2, '0');

    const parseDateParts = (value) => {
      const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(value || '');
      if (!match) return null;
      const year = parseInt(match[1], 10);
      const month = parseInt(match[2], 10);
      const day = parseInt(match[3], 10);
      const date = new Date(Date.UTC(year, month - 1, day));
      if (
        date.getUTCFullYear() !== year ||
        date.getUTCMonth() !== month - 1 ||
        date.getUTCDate() !== day
      ) {
        return null;
      }
      return { year, month, day };
    };

    const parseTimeParts = (value) => {
      const match = /^(\d{2}):(\d{2})$/.exec(value || '');
      if (!match) return null;
      const hour = parseInt(match[1], 10);
      const minute = parseInt(match[2], 10);
      if (hour > 23 || minute > 59) return null;
      return { hour, minute };
    };

    const parseOffsetMinutes = (value) => {
      const match = /^([+-])(\d{2}):(\d{2})$/.exec(value || '');
      if (!match) return 420;
      const sign = match[1] === '-' ? -1 : 1;
      return sign * (parseInt(match[2], 10) * 60 + parseInt(match[3], 10));
    };

    const normalizeDegrees = (degrees) => ((degrees % 360) + 360) % 360;
    const apparentSolarLongitude = (date) => {
      const jd = date.getTime() / dayMs + 2440587.5;
      const t = (jd - 2451545.0) / 36525;
      const l0 = normalizeDegrees(280.46646 + t * (36000.76983 + t * 0.0003032));
      const m = 357.52911 + t * (35999.05029 - 0.0001537 * t);
      const mRad = m * Math.PI / 180;
      const c =
        Math.sin(mRad) * (1.914602 - t * (0.004817 + 0.000014 * t)) +
        Math.sin(2 * mRad) * (0.019993 - 0.000101 * t) +
        Math.sin(3 * mRad) * 0.000289;
      const omega = 125.04 - 1934.136 * t;
      return normalizeDegrees(l0 + c - 0.00569 - 0.00478 * Math.sin(omega * Math.PI / 180));
    };

    const findLiChunUtc = (year) => {
      let low = Date.UTC(year, 1, 2, 0, 0, 0);
      let high = Date.UTC(year, 1, 6, 23, 59, 59);
      const targetLongitude = 315;
      for (let i = 0; i < 60; i += 1) {
        const mid = Math.floor((low + high) / 2);
        if (apparentSolarLongitude(new Date(mid)) < targetLongitude) {
          low = mid;
        } else {
          high = mid;
        }
      }
      return new Date(high);
    };

    const formatInOffset = (date, offsetValue) => {
      const offsetMinutes = parseOffsetMinutes(offsetValue);
      const local = new Date(date.getTime() + offsetMinutes * 60000);
      return `${pad(local.getUTCDate())}/${pad(local.getUTCMonth() + 1)}/${local.getUTCFullYear()} ${pad(local.getUTCHours())}:${pad(local.getUTCMinutes())} UTC${offsetValue}`;
    };

    const formatGanZhiYear = (year) => {
      const stemIndex = ((year - 4) % 10 + 10) % 10;
      const branchIndex = ((year - 4) % 12 + 12) % 12;
      return `${stems[stemIndex][1]}${branches[branchIndex][1]} ${stems[stemIndex][0]} ${branches[branchIndex][0]}`;
    };

    const resolveSolarYear = () => {
      const parts = parseDateParts(kuaBirthDateInput.value);
      if (!parts || parts.year < 1900 || parts.year > 2100) {
        return { error: 'Isi tanggal lahir Masehi 1900-2100.' };
      }

      if (parts.month === 1 || (parts.month === 2 && parts.day <= 2)) {
        return {
          solarYear: parts.year - 1,
          note: `sebelum Li Chun ${parts.year}, jadi basisnya ${parts.year - 1}`
        };
      }

      if (parts.month > 2 || (parts.month === 2 && parts.day >= 6)) {
        return {
          solarYear: parts.year,
          note: `sudah lewat Li Chun ${parts.year}, jadi basisnya ${parts.year}`
        };
      }

      const time = parseTimeParts(kuaBirthTimeInput.value);
      if (!time) {
        return { error: 'Tanggal 3-5 Februari dekat batas Li Chun. Isi jam lahir dulu.' };
      }

      const offsetValue = kuaUtcOffsetSelect.value || '+07:00';
      const offsetMinutes = parseOffsetMinutes(offsetValue);
      const birthUtc = new Date(Date.UTC(parts.year, parts.month - 1, parts.day, time.hour, time.minute) - offsetMinutes * 60000);
      const liChunUtc = findLiChunUtc(parts.year);
      const afterLiChun = birthUtc.getTime() >= liChunUtc.getTime();
      const solarYear = afterLiChun ? parts.year : parts.year - 1;

      return {
        solarYear,
        note: `${afterLiChun ? 'sesudah' : 'sebelum'} Li Chun (${formatInOffset(liChunUtc, offsetValue)})`
      };
    };

    kuaButton.addEventListener('click', () => {
      const resolved = resolveSolarYear();
      if (resolved.error) {
        if (kuaStatus) {
          kuaStatus.textContent = resolved.error;
          kuaStatus.style.color = 'var(--red)';
        }
        if (!kuaBirthDateInput.value) kuaBirthDateInput.focus();
        else kuaBirthTimeInput.focus();
        return;
      }

      const sex = kuaSexSelect.value === 'F' ? 'F' : 'M';
      const kua = calculateMingGua(resolved.solarYear, sex);
      mingGuaSelect.value = String(kua);
      mingGuaSelect.dispatchEvent(new Event('change', { bubbles: true }));

      const form = mingGuaSelect.closest('form');
      const canSave = form ? form.reportValidity() : false;

      if (kuaStatus) {
        kuaStatus.textContent = canSave
          ? `Hasil: ${labels[kua]} · menyimpan profil...`
          : `Hasil: ${labels[kua]} · lengkapi field wajib untuk menyimpan.`;
        kuaStatus.style.color = canSave ? 'var(--green)' : 'var(--gold)';
      }

      if (canSave) {
        kuaButton.disabled = true;
        requestAnimationFrame(() => form.requestSubmit());
      }
    });
  }
});
