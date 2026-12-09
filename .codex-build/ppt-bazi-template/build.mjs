import fs from "node:fs/promises";
import path from "node:path";
import { Presentation, PresentationFile } from "@oai/artifact-tool";

const workspaceDir = "C:/Users/hebir/OneDrive/Documents/MONEYMAGNET/website/bazi-03";
const outputPath = path.join(workspaceDir, "output", "BaZi_Vedic_Client_Report_White_Screenshot.pptx");
const baziChartScreenshotPath = path.join(workspaceDir, "tmp", "natal-chong-desktop.png");

const W = 1280;
const H = 720;
const C = {
  paper: "#FFFFFF",
  paper2: "#FAFAFA",
  ink: "#1C2426",
  muted: "#68706D",
  red: "#8F2D2D",
  gold: "#B18B42",
  jade: "#315C52",
  line: "#D8CDBB",
  white: "#FFFFFF",
};
const TITLE_FONT = "Bebas Neue";
const BODY_FONT = "Cairo";

const deck = Presentation.create({ slideSize: { width: W, height: H } });
deck.theme.defaultFont = BODY_FONT;
const baziChartScreenshot = await fs.readFile(baziChartScreenshotPath);

function addText(slide, text, box, style = {}, name) {
  const shape = slide.shapes.add({
    geometry: "textbox",
    name,
    position: box,
    fill: "none",
    line: { style: "solid", fill: "none", width: 0 },
  });
  shape.text = text;
  shape.text.style = {
    typeface: BODY_FONT,
    fontSize: 22,
    color: C.ink,
    ...style,
  };
  return shape;
}

function addRule(slide, left, top, width, color = C.red, height = 3) {
  return slide.shapes.add({
    geometry: "rect",
    position: { left, top, width, height },
    fill: color,
    line: { style: "solid", fill: color, width: 0 },
  });
}

function addOutline(slide, box, { fill = C.paper2, line = C.line, dashed = false } = {}) {
  return slide.shapes.add({
    geometry: "rect",
    position: box,
    fill,
    line: { style: dashed ? "dashed" : "solid", fill: line, width: 1.2 },
  });
}

function addHeader(slide, title, number) {
  slide.background.fill = C.paper;
  addText(slide, title, { left: 70, top: 42, width: 930, height: 54 }, {
    typeface: TITLE_FONT,
    fontSize: 44,
    bold: false,
    color: C.ink,
  }, `slide-${number}-title`);
  addText(slide, String(number).padStart(2, "0"), { left: 1158, top: 49, width: 52, height: 38 }, {
    typeface: TITLE_FONT,
    fontSize: 22,
    color: C.red,
    alignment: "right",
  });
  addRule(slide, 70, 103, 1140, C.red, 3);
  addText(slide, "BAZI × VEDIC CONSULTATION", { left: 70, top: 681, width: 300, height: 20 }, {
    fontSize: 10,
    bold: true,
    color: C.muted,
  });
}

function styleTable(table, options = {}) {
  const {
    headerRows = 1,
    firstColumn = false,
    fontSize = 14,
    headerFill = C.ink,
    headerColor = C.white,
    bodyFill = C.paper2,
  } = options;
  table.borders.assign({ style: "solid", fill: C.line, width: 1 });
  const all = table.cells.block({ row: 0, column: 0, rowCount: table.rows.length, columnCount: table.columns.length });
  all.assign({
    fill: bodyFill,
    textStyle: { typeface: BODY_FONT, fontSize, color: C.ink },
    margins: { left: 8, right: 8, top: 5, bottom: 5 },
    anchor: "middle",
    horizontalOverflow: "clip",
  });
  if (headerRows > 0) {
    const header = table.cells.block({ row: 0, column: 0, rowCount: headerRows, columnCount: table.columns.length });
    header.assign({
      fill: headerFill,
      textStyle: { typeface: BODY_FONT, fontSize, bold: true, color: headerColor },
      anchor: "middle",
    });
  }
  if (firstColumn) {
    const labels = table.cells.block({ row: headerRows, column: 0, rowCount: table.rows.length - headerRows, columnCount: 1 });
    labels.assign({
      fill: "#E9E1D3",
      textStyle: { typeface: BODY_FONT, fontSize, bold: true, color: C.ink },
      anchor: "middle",
    });
  }
}

function labelValue(slide, label, value, top, width = 320) {
  addText(slide, label.toUpperCase(), { left: 850, top, width, height: 18 }, {
    fontSize: 10,
    bold: true,
    color: C.red,
  });
  addText(slide, value, { left: 850, top: top + 18, width, height: 36 }, {
    fontSize: 18,
    color: C.ink,
  });
  addRule(slide, 850, top + 53, width, C.line, 1);
}

// Slide 1
{
  const slide = deck.slides.add();
  slide.background.fill = C.white;
  addRule(slide, 74, 72, 132, C.red, 5);
  addText(slide, "PRIVATE CONSULTATION REPORT", { left: 74, top: 98, width: 390, height: 32 }, {
    fontSize: 12,
    bold: true,
    color: C.red,
  });
  addText(slide, "[NAMA KLIEN]", { left: 74, top: 150, width: 720, height: 92 }, {
    typeface: TITLE_FONT,
    fontSize: 64,
    color: C.ink,
  }, "client-name");
  addText(slide, "Tanggal lahir  [DD MMMM YYYY]", { left: 78, top: 250, width: 520, height: 42 }, {
    fontSize: 19,
    color: C.muted,
  }, "birth-date");
  addText(slide, "EXECUTIVE SUMMARY", { left: 78, top: 346, width: 420, height: 36 }, {
    typeface: TITLE_FONT,
    fontSize: 28,
    color: C.gold,
  });
  addRule(slide, 78, 390, 1060, C.gold, 1);
  addText(slide, "", { left: 78, top: 414, width: 1020, height: 184 }, {
    fontSize: 24,
    color: C.muted,
  }, "executive-summary");
  addText(slide, "BAZI × VEDIC", { left: 1000, top: 654, width: 200, height: 24 }, {
    typeface: TITLE_FONT,
    fontSize: 16,
    color: C.muted,
    alignment: "right",
  });
}

// Slide 2
{
  const slide = deck.slides.add();
  addHeader(slide, "BAZI CHART & INTERAKSI", 2);
  addText(slide, "CHART EMPAT PILAR", { left: 70, top: 128, width: 300, height: 24 }, {
    fontSize: 11,
    bold: true,
    color: C.red,
  });
  slide.images.add({
    blob: baziChartScreenshot,
    contentType: "image/png",
    alt: "Screenshot chart Empat Pilar dari engine BaZi",
    fit: "cover",
    crop: { left: 0.04, top: 0.17, right: 0.04, bottom: 0.09 },
    position: { left: 70, top: 158, width: 745, height: 482 },
  });
  labelValue(slide, "Day Master", "[ISI DARI KALKULATOR]", 144);
  labelValue(slide, "Yong Shen", "[DIISI MANUAL]", 226);
  labelValue(slide, "Ji Shen", "[DIISI MANUAL]", 308);

  addText(slide, "INTERAKSI TERDETEKSI", { left: 850, top: 390, width: 320, height: 24 }, {
    fontSize: 11,
    bold: true,
    color: C.red,
  });
  const interactions = slide.tables.add({
    rows: 5,
    columns: 2,
    left: 850,
    top: 420,
    width: 360,
    height: 220,
    columnWidths: [105, 255],
    values: [
      ["Jenis", "Hasil kalkulator"],
      ["Clash", "[ISI]"],
      ["Harm", "[ISI]"],
      ["Punishment", "[ISI]"],
      ["Harmony", "[ISI]"],
    ],
  });
  styleTable(interactions, { fontSize: 16, headerFill: C.ink });
}

// Slide 3
{
  const slide = deck.slides.add();
  addHeader(slide, "LUCK PILLAR", 3);
  addText(slide, "CATATAN KONSULTAN", { left: 70, top: 132, width: 300, height: 22 }, {
    fontSize: 11,
    bold: true,
    color: C.red,
  });
  addOutline(slide, { left: 70, top: 160, width: 1140, height: 150 }, { dashed: true });
  addText(slide, "[TULIS ANALISIS / PENEKANAN UTAMA DI SINI]", { left: 92, top: 184, width: 1096, height: 100 }, {
    fontSize: 18,
    color: C.muted,
  });
  addText(slide, "EMPAT LUCK PILLAR BERIKUTNYA", { left: 70, top: 344, width: 410, height: 22 }, {
    fontSize: 11,
    bold: true,
    color: C.red,
  });
  const luck = slide.tables.add({
    rows: 5,
    columns: 6,
    left: 70,
    top: 374,
    width: 1140,
    height: 260,
    columnWidths: [110, 200, 185, 185, 210, 250],
    values: [
      ["Urutan", "Periode Usia", "Rentang Tahun", "Luck Pillar", "Fokus Elemen", "Catatan"],
      ["01", "[ISI]", "[ISI]", "[ISI]", "[ISI]", "[ISI]"],
      ["02", "[ISI]", "[ISI]", "[ISI]", "[ISI]", "[ISI]"],
      ["03", "[ISI]", "[ISI]", "[ISI]", "[ISI]", "[ISI]"],
      ["04", "[ISI]", "[ISI]", "[ISI]", "[ISI]", "[ISI]"],
    ],
  });
  styleTable(luck, { fontSize: 17, headerFill: C.jade });
}

// Slide 4
{
  const slide = deck.slides.add();
  addHeader(slide, "ANNUAL PILLAR 10 TAHUN", 4);
  addText(slide, "CATATAN KONSULTAN", { left: 70, top: 126, width: 300, height: 22 }, {
    fontSize: 11,
    bold: true,
    color: C.red,
  });
  addOutline(slide, { left: 70, top: 152, width: 1140, height: 104 }, { dashed: true });
  addText(slide, "[TULIS TEMA DEKADE, PERIODE KUNCI, ATAU PERINGATAN DI SINI]", { left: 92, top: 180, width: 1096, height: 48 }, {
    fontSize: 18,
    color: C.muted,
  });
  const annualRows = [["Tahun", "Annual Pillar", "Relasi Batang", "Interaksi Cabang", "Tema / Catatan"]];
  for (let i = 0; i < 10; i += 1) annualRows.push([`[${i + 1}]`, "[ISI]", "[ISI]", "[ISI]", "[ISI]"]);
  const annual = slide.tables.add({
    rows: 11,
    columns: 5,
    left: 70,
    top: 286,
    width: 1140,
    height: 368,
    columnWidths: [140, 210, 235, 245, 310],
    values: annualRows,
  });
  styleTable(annual, { fontSize: 16, headerFill: C.ink });
}

// Slide 5
{
  const slide = deck.slides.add();
  addHeader(slide, "VEDIC CHART", 5);
  addText(slide, "RASI / D1", { left: 70, top: 132, width: 180, height: 22 }, {
    fontSize: 11,
    bold: true,
    color: C.red,
  });
  const vedic = slide.tables.add({
    rows: 4,
    columns: 4,
    left: 70,
    top: 166,
    width: 620,
    height: 458,
    columnWidths: [155, 155, 155, 155],
    values: [
      ["ARIES\n[ISI]", "TAURUS\n[ISI]", "GEMINI\n[ISI]", "CANCER\n[ISI]"],
      ["PISCES\n[ISI]", "", "", "LEO\n[ISI]"],
      ["AQUARIUS\n[ISI]", "", "", "VIRGO\n[ISI]"],
      ["CAPRICORN\n[ISI]", "SAGITTARIUS\n[ISI]", "SCORPIO\n[ISI]", "LIBRA\n[ISI]"],
    ],
  });
  styleTable(vedic, { headerRows: 0, fontSize: 17, bodyFill: C.paper2 });
  vedic.merge({ startRow: 1, endRow: 2, startColumn: 1, endColumn: 2 });
  vedic.getCell(1, 1).value = "";
  vedic.getCell(1, 1).fill = "#E9E1D3";
  addText(slide, "VEDIC CHART", { left: 245, top: 347, width: 270, height: 42 }, {
    typeface: TITLE_FONT,
    fontSize: 28,
    color: C.red,
    alignment: "center",
  });
  addText(slide, "[ISI POSISI PLANET]", { left: 245, top: 399, width: 270, height: 34 }, {
    typeface: BODY_FONT,
    fontSize: 17,
    color: C.muted,
    alignment: "center",
  });

  addText(slide, "DATA UTAMA", { left: 756, top: 132, width: 220, height: 22 }, {
    fontSize: 11,
    bold: true,
    color: C.red,
  });
  const core = slide.tables.add({
    rows: 7,
    columns: 2,
    left: 756,
    top: 166,
    width: 454,
    height: 352,
    columnWidths: [190, 264],
    values: [
      ["Parameter", "Hasil"],
      ["Ascendant", "[ISI]"],
      ["Moon Sign", "[ISI]"],
      ["Sun Sign", "[ISI]"],
      ["Nakshatra", "[ISI]"],
      ["Ayanamsa", "[ISI]"],
      ["House System", "[ISI]"],
    ],
  });
  styleTable(core, { firstColumn: true, fontSize: 17, headerFill: C.jade });
  addText(slide, "CATATAN", { left: 756, top: 550, width: 150, height: 20 }, {
    fontSize: 10,
    bold: true,
    color: C.red,
  });
  addText(slide, "[ISI CATATAN TENTANG CHART VEDIC]", { left: 756, top: 576, width: 454, height: 64 }, {
    fontSize: 16,
    color: C.muted,
  });
}

// Slide 6
{
  const slide = deck.slides.add();
  addHeader(slide, "PLANETARY POSITIONS & STATUS", 6);
  addText(slide, "DAFTAR PLANET", { left: 70, top: 132, width: 260, height: 22 }, {
    fontSize: 11,
    bold: true,
    color: C.red,
  });
  const planets = ["Sun", "Moon", "Mars", "Mercury", "Jupiter", "Venus", "Saturn", "Rahu", "Ketu"];
  const rows = [["Planet", "Sign", "House", "Degree", "Nakshatra", "Pada", "AK / DK / dll.", "Status"]];
  for (const planet of planets) rows.push([planet, "[ISI]", "[ISI]", "[ISI]", "[ISI]", "[ISI]", "[ISI]", "[ISI]"]);
  const planetTable = slide.tables.add({
    rows: 10,
    columns: 8,
    left: 70,
    top: 164,
    width: 1140,
    height: 470,
    columnWidths: [118, 135, 100, 120, 175, 85, 190, 217],
    values: rows,
  });
  styleTable(planetTable, { fontSize: 16, headerFill: C.ink });
  addText(slide, "Contoh status: exalted, debilitated, own sign, combust, retrograde, atau netral.", { left: 70, top: 646, width: 900, height: 22 }, {
    fontSize: 11,
    color: C.muted,
  });
}

// Slide 7
{
  const slide = deck.slides.add();
  addHeader(slide, "REMEDY", 7);
  addText(slide, "PRIORITAS UTAMA", { left: 70, top: 132, width: 260, height: 22 }, {
    fontSize: 11,
    bold: true,
    color: C.red,
  });
  addOutline(slide, { left: 70, top: 164, width: 1140, height: 116 }, { fill: "#E9E1D3", line: C.gold });
  addText(slide, "[TULIS REMEDY PRIORITAS DAN TUJUANNYA]", { left: 94, top: 194, width: 1092, height: 56 }, {
    fontSize: 23,
    color: C.ink,
  });
  const remedy = slide.tables.add({
    rows: 6,
    columns: 5,
    left: 70,
    top: 324,
    width: 1140,
    height: 310,
    columnWidths: [150, 255, 340, 180, 215],
    values: [
      ["Prioritas", "Area", "Rekomendasi", "Frekuensi", "Catatan"],
      ["01", "[ISI]", "[ISI]", "[ISI]", "[ISI]"],
      ["02", "[ISI]", "[ISI]", "[ISI]", "[ISI]"],
      ["03", "[ISI]", "[ISI]", "[ISI]", "[ISI]"],
      ["04", "[ISI]", "[ISI]", "[ISI]", "[ISI]"],
      ["05", "[ISI]", "[ISI]", "[ISI]", "[ISI]"],
    ],
  });
  styleTable(remedy, { fontSize: 17, headerFill: C.jade });
}

// Slide 8
{
  const slide = deck.slides.add();
  addHeader(slide, "BIDANG KERJA SESUAI YONG SHEN", 8);
  addText(slide, "YONG SHEN", { left: 70, top: 132, width: 160, height: 22 }, {
    fontSize: 11,
    bold: true,
    color: C.red,
  });
  addText(slide, "[DIISI MANUAL]", { left: 70, top: 160, width: 330, height: 52 }, {
    typeface: BODY_FONT,
    fontSize: 27,
    color: C.ink,
  });
  addText(slide, "ARAH UTAMA", { left: 470, top: 132, width: 170, height: 22 }, {
    fontSize: 11,
    bold: true,
    color: C.red,
  });
  addText(slide, "[TULIS PRINSIP PEMILIHAN BIDANG KERJA]", { left: 470, top: 160, width: 740, height: 58 }, {
    fontSize: 20,
    color: C.muted,
  });
  const careers = slide.tables.add({
    rows: 7,
    columns: 5,
    left: 70,
    top: 252,
    width: 1140,
    height: 382,
    columnWidths: [115, 250, 310, 240, 225],
    values: [
      ["Urutan", "Elemen / Fungsi", "Bidang Kerja", "Peran yang Cocok", "Catatan"],
      ["01", "[ISI]", "[ISI]", "[ISI]", "[ISI]"],
      ["02", "[ISI]", "[ISI]", "[ISI]", "[ISI]"],
      ["03", "[ISI]", "[ISI]", "[ISI]", "[ISI]"],
      ["04", "[ISI]", "[ISI]", "[ISI]", "[ISI]"],
      ["05", "[ISI]", "[ISI]", "[ISI]", "[ISI]"],
      ["06", "[ISI]", "[ISI]", "[ISI]", "[ISI]"],
    ],
  });
  styleTable(careers, { fontSize: 17, headerFill: C.ink });
}

await fs.mkdir(path.dirname(outputPath), { recursive: true });
const pptx = await PresentationFile.exportPptx(deck);
await pptx.save(outputPath);
console.log(outputPath);

