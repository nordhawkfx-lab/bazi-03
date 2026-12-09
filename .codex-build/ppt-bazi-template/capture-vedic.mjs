import fs from "node:fs/promises";
import path from "node:path";
import { spawn } from "node:child_process";
import { pathToFileURL } from "node:url";

const input = "C:/Users/hebir/Downloads/gemini-code-1794728601424.html";
const chrome = "C:/Program Files/Google/Chrome/Application/chrome.exe";

const html = await fs.readFile(input, "utf8");
const title = html.match(/<h2>(Peta Natal[\s\S]*?)<\/h2>/i)?.[1];
const table = html.match(/<h2>Peta Natal[\s\S]*?<table>([\s\S]*?)<\/table>/i)?.[1];
const thead = table?.match(/<thead>([\s\S]*?)<\/thead>/i)?.[1];
const tbody = table?.match(/<tbody>([\s\S]*?)<\/tbody>/i)?.[1];
const rows = tbody ? [...tbody.matchAll(/<tr>[\s\S]*?<\/tr>/gi)].map(match => match[0]) : [];
if (!title || !thead || rows.length < 12) throw new Error("Bagian Peta Natal tidak lengkap pada HTML sumber.");

const css = `
*{box-sizing:border-box} body{margin:0;padding:24px;background:#F7F7F5;color:#111;font-family:Arial,sans-serif}
h2{font-size:30px;margin:0 0 16px;border-left:8px solid #E32219;padding-left:16px}
table{width:100%;border-collapse:collapse;font-size:14px;line-height:1.25;background:#fff}
th,td{border:1px solid #bbb;padding:7px 9px;text-align:left;vertical-align:top}
th{background:#111;color:#fff;font-weight:700}
.badge{display:inline-block;padding:2px 6px;border:1px solid currentColor;border-radius:3px;font-size:11px;font-weight:700}
.badge-red{color:#E32219}.badge-green{color:#177245}.badge-blue{color:#165DFF}.badge-orange{color:#A65A00}
`;

async function capture(name, label, selectedRows) {
  const wrapper = path.resolve(`assets/${name}.html`);
  const output = path.resolve(`assets/${name}.png`);
  await fs.writeFile(wrapper, `<!doctype html><html><head><meta charset="utf-8"><style>${css}</style></head><body><h2>${title} · ${label}</h2><table><thead>${thead}</thead><tbody>${selectedRows.join("")}</tbody></table></body></html>`, "utf8");
  await new Promise((resolve, reject) => {
    const child = spawn(chrome, [
      "--headless=new",
      "--disable-gpu",
      "--hide-scrollbars",
      "--window-size=1600,780",
      `--screenshot=${output}`,
      pathToFileURL(wrapper).href,
    ], { windowsHide: true, stdio: "ignore" });
    child.on("error", reject);
    child.on("exit", code => code === 0 ? resolve() : reject(new Error(`Chrome exit ${code}`)));
  });
  return output;
}

console.log(await capture("vedic-houses-01-06", "Khana 1–6", rows.slice(0, 6)));
console.log(await capture("vedic-houses-07-12", "Khana 7–12", rows.slice(6, 12)));
