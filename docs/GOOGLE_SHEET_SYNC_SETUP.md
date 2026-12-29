# Google Sheets Automatic Sync Setup Guide (Custom for OM SAI 21-Tab Sheet)

Your Google Sheet (`https://docs.google.com/spreadsheets/d/1m24pDh-feEmZZSnbX8J9ArIviTA5rqvn/`) has **21 category tabs** (`A.I.f.b`, `GiMS tubes`, `Crc pipe & tubes`, `MS pipes od`, `GI pipes`, `Roofing sheets`, `Hardware`, `Euro guard gutter`, `Aluminium sheets`, `GI sheets `, `MS crc sheets`, `Ecopro`, `Multiwall poly`, `Gi chainlink`, `Zemboo products`, `Gi welded mesh`, `Polycarbonate rolls`, `Red roll`, `In meters `, `Gi welded mesh cut pc`, `Gi Alfa`).

Each tab has:
- **Left side (Columns A–E):** Price List (`Product Name`, `Rate`, `Weight`, `Selling Price`, `18FT/20FT` lengths)
- **Right side (Columns F–V):** Warehouse Location blocks (`Name`, `Location`, `Capacity`, `Qunt`)

The custom Google Apps Script below automatically parses **both** the left-side Price List and right-side Location/Capacity/Qunt blocks and syncs them to `https://darkcyan-ape-454444.hostingersite.com/api/sync_google_sheet.php`!

---

## Step 1: Paste the Custom Apps Script

1. Open your Google Sheet → click **Extensions → Apps Script**.
2. Delete any existing code and paste this script:

```javascript
const ERP_SYNC_URL = 'https://darkcyan-ape-454444.hostingersite.com/api/sync_google_sheet.php';
const ERP_SYNC_TOKEN = 'omsai_gsheet_2026_secret_9842';

function onOpen() {
  SpreadsheetApp.getUi()
    .createMenu('OM SAI ERP')
    .addItem('Sync Current Tab Now', 'syncCurrentTab')
    .addItem('Sync All 21 Tabs Now', 'syncAllTabs')
    .addToUi();
}

// Installable trigger: auto-syncs the edited tab whenever a cell is changed
function onSheetEditTrigger(e) {
  if (!e || !e.range) return;
  const sheet = e.range.getSheet();
  if (e.range.getRow() <= 1) return;
  syncSheetData(sheet);
}

function syncCurrentTab() {
  const sheet = SpreadsheetApp.getActiveSpreadsheet().getActiveSheet();
  const res = syncSheetData(sheet);
  SpreadsheetApp.getUi().alert(`Tab "${sheet.getName()}" synced! Created: ${res.created || 0}, Updated: ${res.updated || 0}`);
}

function syncAllTabs() {
  const sheets = SpreadsheetApp.getActiveSpreadsheet().getSheets();
  let totalCreated = 0, totalUpdated = 0;
  for (let i = 0; i < sheets.length; i++) {
    const res = syncSheetData(sheets[i]);
    totalCreated += (res.created || 0);
    totalUpdated += (res.updated || 0);
  }
  SpreadsheetApp.getUi().alert(`All Tabs Synced! Created: ${totalCreated}, Updated: ${totalUpdated}`);
}

function cleanNum(val) {
  if (typeof val === 'number') return val;
  const s = String(val || '').replace(/,/g, '').replace(/\/-/g, '').replace(/[^0-9.\-]/g, '');
  const n = parseFloat(s);
  return isNaN(n) ? 0 : n;
}

function syncSheetData(sheet) {
  const data = sheet.getDataRange().getValues();
  if (data.length < 2) return { created: 0, updated: 0 };

  const tabName = sheet.getName().trim();
  const categoryName = String(data[0][0] || tabName).trim() || tabName;
  const isLengthTab = tabName.toLowerCase().includes('a.i.f.b') || categoryName.toLowerCase().includes('angle');

  // Detect left-side Price List columns from rows 1-3
  let rateCol = -1, weightCol = -1, priceCol = -1;
  for (let r = 0; r < Math.min(3, data.length); r++) {
    for (let c = 1; c <= Math.min(7, data[r].length - 1); c++) {
      const h = String(data[r][c] || '').toLowerCase().trim();
      if (h.includes('rate') && rateCol === -1) rateCol = c;
      if ((h.includes('weight') || h.includes('wt')) && weightCol === -1) weightCol = c;
      if (h.includes('selling price') && priceCol === -1) priceCol = c;
    }
  }
  if (rateCol === -1 && priceCol !== -1) rateCol = priceCol;
  if (rateCol === -1) rateCol = 2; // fallback Col C

  // Detect right-side Location/Capacity/Qunt blocks
  const locMap = {}; // lowercase name -> { loc, cap, qty }
  for (let r = 0; r < data.length; r++) {
    for (let c = 4; c < data[r].length; c++) {
      const cell = String(data[r][c] || '').trim();
      // If we see a location code in Col+1 or a "Name" header
      if (r >= 2 && cell !== '' && cell.toLowerCase() !== 'name') {
        const nextCell = String(data[r][c + 1] || '').trim().toUpperCase();
        if (/^[A-Z]{1,3}[-]?\d+/.test(nextCell) || nextCell.includes('GROUND') || nextCell.includes('ROW') || nextCell.includes('SIDE')) {
          const capVal = cleanNum(data[r][c + 2]);
          const qtyVal = cleanNum(data[r][c + 3]);
          const key = cell.toLowerCase().replace(/\s+/g, '');
          locMap[key] = { loc: nextCell, cap: capVal, qty: qtyVal };
        }
      }
    }
  }

  const products = [];
  for (let r = 2; r < data.length; r++) {
    const pName = String(data[r][0] || '').trim();
    if (!pName || pName.toLowerCase() === 'size' || pName.toLowerCase() === 'name') continue;

    const rateVal = cleanNum(data[r][rateCol]);
    const weightVal = weightCol >= 0 ? cleanNum(data[r][weightCol]) : 0;
    if (rateVal <= 0 && weightVal <= 0) continue; // skip subheader rows

    const key = pName.toLowerCase().replace(/\s+/g, '');
    const locInfo = locMap[key] || { loc: '', cap: 0, qty: 0 };

    let mode = 'per_piece';
    if (weightVal > 0 && rateVal > 0) mode = 'weight_x_cost';
    else if (tabName.toLowerCase().includes('meter')) mode = 'per_meter';
    else if (tabName.toLowerCase().includes('roofing')) mode = 'per_foot';

    products.push({
      product_name: pName,
      category: categoryName,
      calculation_mode: mode,
      rate: rateVal,
      weight: weightVal,
      quantity: locInfo.qty,
      location_code: locInfo.loc,
      capacity: locInfo.cap,
      length_label: isLengthTab ? '18 ft' : ''
    });
  }

  if (products.length === 0) return { created: 0, updated: 0 };

  let created = 0, updated = 0;
  for (let i = 0; i < products.length; i += 100) {
    const resp = UrlFetchApp.fetch(ERP_SYNC_URL, {
      method: 'post',
      contentType: 'application/json',
      payload: JSON.stringify({ token: ERP_SYNC_TOKEN, products: products.slice(i, i + 100) }),
      muteHttpExceptions: true
    });
    const res = JSON.parse(resp.getContentText());
    created += (res.created || 0);
    updated += (res.updated || 0);
  }
  return { created, updated };
}
```

3. Click **Save** (`Ctrl+S`).

---

## Step 2: Enable Automatic Real-Time Trigger

1. In Apps Script left sidebar, click **Triggers** (clock icon) → **+ Add Trigger**.
2. Set:
   - **Function to run:** `onSheetEditTrigger`
   - **Event source:** `From spreadsheet`
   - **Event type:** `On edit`
3. Click **Save** and authorize when prompted.
4. Refresh the Google Sheet, then click **OM SAI ERP → Sync All 21 Tabs Now** to do the initial sync!
