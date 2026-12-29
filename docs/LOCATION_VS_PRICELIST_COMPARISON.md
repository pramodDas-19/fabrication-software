# Location.xlsx vs Om Sai Price List — Product Name Comparison

This report compares all **667 rows** across **27 locations** in `Location.xlsx` against `Om sai price list .xlsx` (`products` table).

## Summary
- **Total rows in `Location.xlsx`:** 667
- **Matched automatically to Price List / DB:** 280 rows (see `docs/location_matched_mapping.csv`)
- **Unmatched (need client confirmation/mapping):** 387 rows (**350 unique product names**, see `docs/location_unmatched_mapping.csv`)

> **Tip for Client:** Open `docs/location_unmatched_mapping.csv` in Excel and fill in the **"Client Action / Correct Price List Name"** column (or mark `CREATE NEW` if it's a new product not in the price list).

## All 280 Matched Rows

| # | Location | Location.xlsx Name | Matched Price List / DB Name | Cap | Qty | Match Type |
| :--- | :--- | :--- | :--- | :---: | :---: | :--- |
| 1 | A1 | `50X50X1.8 GP` | `50x50x1.80GI` | 25 | 23 | GP/GI Equivalent |
| 2 | A1 | `75X25X2 MS` | `75X25X2MM MS` | 43 | 43 | Normalized |
| 3 | A1 | `40X10X 1.4GP` | `40x10x1.4mm GP` | 100 | 53 | Normalized |
| 4 | A1 | `75X25X1.4 GP` | `75x25x1.40 GI` | 11 | 8 | GP/GI Equivalent |
| 5 | A1 | `60X40X 2 MS` | `60x40x2.00MS` | 11 | 7 | Normalized |
| 6 | A1 | `80X40X2 MS` | `80x40x2.00MS` | 20 | 9 | Normalized |
| 7 | A1 | `60X40X2 MS` | `60x40x2.00MS` | 11 | 4 | Normalized |
| 8 | A1 | `200X25X1.6 GP` | `200x25x1.60  GI` | 16 | 8 | GP/GI Equivalent |
| 9 | A1 | `50x10x1.4 GP` | `50x10x1.4mm GP` | 101 | 101 | Normalized |
| 10 | A1 | `40X10X1.4 GP` | `40x10x1.4mm GP` | 103 | 103 | Normalized |
| 11 | A1 | `25X25X1.4 GP` | `25x25x1.40GI` | 220 | 210 | GP/GI Equivalent |
| 12 | A1 | `75X25X2 MS` | `75X25X2MM MS` | 39 | 36 | Normalized |
| 13 | A1 | `72X72X2 MS` | `72x72x2.00MS` | 24 | 18 | Normalized |
| 14 | A1 | `50X50X2 MS` | `50x50x2.00MS` | 24 | 12 | Normalized |
| 15 | A1 | `50X25X2 MS` | `50x25x2.00MS` | 45 | 45 | Normalized |
| 16 | A1 | `50X10X1.4 GP` | `50x10x1.4mm GP` | 100 | 66 | Normalized |
| 17 | A1 | `20X20X3 L Angle` | `20X20X3mm L` | 151 | 151 | Normalized |
| 18 | A1 | `80x40x2 MS` | `80x40x2.00MS` | 60 | 52 | Normalized |
| 19 | A1 | `50X50X2 MS` | `50x50x2.00MS` | 48 | 49 | Normalized |
| 20 | A1 | `50X25X3 MS` | `50x25x3.00MS` | 75 | 54 | Normalized |
| 21 | A1 | `60X40X1.4 GP` | `60x40x1.40GI` | 36 | 32 | GP/GI Equivalent |
| 22 | A1 | `80X40X1.6 MS` | `80x40x1.60MS` | 70 | 62 | Normalized |
| 23 | A1 | `50X50X1.6 MS` | `50x50x1.60MS` | 50 | 46 | Normalized |
| 24 | A1 | `20X20X1.2 GP` | `20x20x1.20mm GP` | 230 | 224 | Normalized |
| 25 | A1 | `30X30X1.4 GP` | `30x30x1.40GI` | 143 | 143 | GP/GI Equivalent |
| 26 | A1 | `25x25x1.6 MS` | `25x25x1.60 MS` | 130 | 92 | Normalized |
| 27 | A1 | `60X40X2 MS` | `60x40x2.00MS` | 90 | 78 | Normalized |
| 28 | A1 | `40X40X2 MS` | `40x40x2mm MS` | 79 | 79 | Normalized |
| 29 | A1 | `25X25X2 MS` | `25x25x2.00 MS` | 100 | 100 | Normalized |
| 30 | A1 | `40X20X1.4 GP` | `40x20x1.4mm GI` | 90 | 61 | GP/GI Equivalent |
| 31 | A1 | `20X20X1.2 GP` | `20x20x1.20mm GP` | 69 | 69 | Normalized |
| 32 | A1 | `40X10X1.4 GP` | `40x10x1.4mm GP` | 100 | 100 | Normalized |
| 33 | A1 | `60X40X1.6 MS` | `60x40x1.60MS` | 39 | 39 | Normalized |
| 34 | A1 | `50X50X1.8 GP` | `50x50x1.80GI` | 46 | 33 | GP/GI Equivalent |
| 35 | A1 | `25X10 Flat` | `25x10 Flat` | 60 | 37 | Exact |
| 36 | A1 | `60X40X 1.6 MS` | `60x40x1.60MS` | 40 | 25 | Normalized |
| 37 | A2 | `32 OD MS 7.800` | `32OD 1.6mm ms pipe (7.8 kg)` | 42 | 27 | OD+Weight |
| 38 | A2 | `32 OD MS 7.800` | `32OD 1.6mm ms pipe (7.8 kg)` | 30 | 25 | OD+Weight |
| 39 | A2 | `50X25X1.4 GP` | `50x25x1.40GI` | 100 | 95 | GP/GI Equivalent |
| 40 | A2 | `60X40X1.4 GP` | `60x40x1.40GI` | 31 | 31 | GP/GI Equivalent |
| 41 | A2 | `25X25X1.8 GP` | `25x25x1.80GI` | 31 | 20 | GP/GI Equivalent |
| 42 | A2 | `50X25X 1.6 MS` | `50x25x1.60MS` | 75 | 62 | Normalized |
| 43 | A2 | `40X20X1.6 GP` | `40x20x1.60GI` | 100 | 85 | GP/GI Equivalent |
| 44 | A2 | `30X30X1.8 GP` | `30x30x1.80GI` | 120 | 81 | GP/GI Equivalent |
| 45 | A2 | `25X25X1 GP` | `25x25x1mm GP` | 130 | 87 | Normalized |
| 46 | A2 | `40X20X1.6 GP` | `40x20x1.60GI` | 106 | 97 | GP/GI Equivalent |
| 47 | A2 | `40X20X1.6 GP` | `40x20x1.60GI` | 106 | 106 | GP/GI Equivalent |
| 48 | A2 | `65X8X FLAT` | `65x8 flat` | 50 | 22 | Normalized |
| 49 | A2 | `40X3X FLAT` | `40x3 Flat` | 150 | 13 | Normalized |
| 50 | A2 | `50X8X FLAT` | `50x8 Flat` | 50 | 29 | Normalized |
| 51 | A2 | `65X10X FLAT` | `65x10 Flat` | 36 | 16 | Normalized |
| 52 | A2 | `30X30X3 MS` | `30x30x3.00MS` | 70 | 32 | Normalized |
| 53 | A2 | `100X10 FLAT` | `100x10 Flat` | 25 | 12 | Exact |
| 54 | A2 | `30X6 FLAT` | `30x6 Flat` | 70 | 30 | Exact |
| 55 | A2 | `40X10 FLAT` | `40x10 Flat` | 46 | 36 | Exact |
| 56 | A2 | `50X10X FLAT` | `50x10 Flat` | 46 | 36 | Normalized |
| 57 | A2 | `30X30X3 MS` | `30x30x3.00MS` | 60 | 46 | Normalized |
| 58 | A2 | `50X50X6 L ANGLE` | `50X50X6mm L` | 65 | 65 | Normalized |
| 59 | A2 | `40X20X2 MS` | `40x20x2.00MS` | 60 | 36 | Normalized |
| 60 | A2 | `50X3X FLAT` | `50x3 Flat` | 100 | 50 | Normalized |
| 61 | A2 | `100x8x FLAT` | `100x8 Flat` | 32 | 27 | Normalized |
| 62 | A2 | `40X8X FLAT` | `40x8 Flat` | 50 | 40 | Normalized |
| 63 | A2 | `40X6X FLAT` | `40x6 Flat` | 68 | 48 | Normalized |
| 64 | A2 | `30X30X2 MS` | `30x30x2.00MS` | 75 | 59 | Normalized |
| 65 | A2 | `40X20X1.6 MS` | `40x20x1.60MS` | 78 | 73 | Normalized |
| 66 | A2 | `65X8X FLAT` | `65x8 flat` | 45 | 15 | Normalized |
| 67 | A2 | `65X6X FLAT` | `65X6 Flat` | 66 | 36 | Normalized |
| 68 | A2 | `50X6X FLAT` | `50x6 Flat` | 100 | 45 | Normalized |
| 69 | A2 | `25X25X1.2 MS` | `25x25x1.20 MS` | 90 | 59 | Normalized |
| 70 | A2 | `20x20x2.0 MS` | `20x20x2mm MS` | 120 | 87 | Normalized |
| 71 | A2 | `20X20X1.6 MS` | `20x20x1.6mm MS` | 160 | 133 | Normalized |
| 72 | A2 | `25 ROUND BAR` | `25mm Round Bar` | 90 | 46 | Normalized |
| 73 | A2 | `40X40X4 L ANGLE 18FT` | `40X40X4mm L` | 100 | 46 | Normalized |
| 74 | A2 | `40X40X6 L ANGLE` | `40X40X6mm L` | 80 | 57 | Normalized |
| 75 | A2 | `50X50X4 L ANGLE` | `50X50X4mm L` | 90 | 45 | Normalized |
| 76 | A3 | `25 OD MS 6.600` | `25OD 1.6mm ms pipe (6.6 kg)` | 70 | 49 | OD+Weight |
| 77 | A3 | `38 OD MS 12.200` | `38OD 2mm ms pipe (12.2 kg)` | 60 | 44 | OD+Weight |
| 78 | A3 | `25 OD MS 6.600` | `25OD 1.6mm ms pipe (6.6 kg)` | 66 | 66 | OD+Weight |
| 79 | A3 | `125X25X1.6 GP` | `125x25x1.60  GI` | 31 | 21 | GP/GI Equivalent |
| 80 | A3 | `25X25X2 MS` | `25x25x2.00 MS` | 150 | 56 | Normalized |
| 81 | A3 | `40x20x2 GP` | `40x20x2.00GI` | 118 | 118 | GP/GI Equivalent |
| 82 | A3 | `26X13X1.4 GP` | `26x13x1.4mm GP` | 160 | 113 | Normalized |
| 83 | A3 | `20x20x1.6 GP` | `20x20x1.60GI` | 150 | 99 | GP/GI Equivalent |
| 84 | A3 | `20X20X1.6 GP` | `20x20x1.60GI` | 160 | 128 | GP/GI Equivalent |
| 85 | A3 | `30X30X1.6 MS` | `30x30x1.60MS` | 90 | 90 | Normalized |
| 86 | A3 | `20X20X1.4 GP` | `20x20x1.40GI` | 170 | 130 | GP/GI Equivalent |
| 87 | A3 | `20X20X1.4 GP` | `20x20x1.40GI` | 170 | 157 | GP/GI Equivalent |
| 88 | A3 | `20X20X1.6 GP` | `20x20x1.60GI` | 170 | 156 | GP/GI Equivalent |
| 89 | A3 | `25X25X3 MS` | `25x25x3.00 MS` | 105 | 75 | Normalized |
| 90 | A3 | `20X20X1.6 GP` | `20x20x1.60GI` | 140 | 140 | GP/GI Equivalent |
| 91 | A3 | `20X20X1.8 GP` | `20x20x1.80GI` | 240 | 106 | GP/GI Equivalent |
| 92 | A3 | `50X50X5 L ANGLE` | `50X50X5mm L` | 73 | 73 | Normalized |
| 93 | A3 | `20X20 SQ BAR 20FT` | `20x20 Sq Bar` | 90 | 45 | Normalized |
| 94 | A3 | `25X25X4 L ANGLE` | `25X25X4mm L` | 180 | 84 | Normalized |
| 95 | A3 | `30X30X1.6 MS` | `30x30x1.60MS` | 100 | 11 | Normalized |
| 96 | A3 | `65X65X6 L ANGLE` | `65X65X6mm L` | 50 | 17 | Normalized |
| 97 | A3 | `65X65X5 L ANGLE` | `65X65X5mm L` | 50 | 39 | Normalized |
| 98 | A3 | `40X40X5 L ANGLE` | `40X40X5mm L` | 42 | 42 | Normalized |
| 99 | A4 | `125X25X1.6 GP` | `125x25x1.60  GI` | 20 | 17 | GP/GI Equivalent |
| 100 | A4 | `50X50X1.6 GP` | `50x50x1.60GI` | 80 | 21 | GP/GI Equivalent |
| 101 | A4 | `38X38X3 MS` | `38x38x3mm MS` | 80 | 11 | Normalized |
| 102 | A4 | `38X38X1.6 MS` | `38x38x1.60MS` | 25 | 9 | Normalized |
| 103 | A4 | `80X40X1.6 GP` | `80x40x1.60GI` | 50 | 18 | GP/GI Equivalent |
| 104 | A4 | `38X38X1.6 GP` | `38x38x1.60GI` | 50 | 68 | GP/GI Equivalent |
| 105 | A4 | `15X15X1.4 GP` | `15X15X1.4mm GP` | 450 | 197 | Normalized |
| 106 | A4 | `50X25X2 GP` | `50x25x2.00GI` | 120 | 93 | GP/GI Equivalent |
| 107 | A4 | `12MM POLISH BAR` | `12mm polish bar` | 375 | 125 | Exact |
| 108 | A4 | `25X25X1.8 GP` | `25x25x1.80GI` | 180 | 79 | GP/GI Equivalent |
| 109 | A4 | `50X25X2 GP` | `50x25x2.00GI` | 90 | 78 | GP/GI Equivalent |
| 110 | A4 | `25X25X1.4 GP` | `25x25x1.40GI` | 200 | 124 | GP/GI Equivalent |
| 111 | A4 | `30X30X1.6 GP` | `30x30x1.60GI` | 128 | 128 | GP/GI Equivalent |
| 112 | A4 | `26X13X1.4 GP` | `26x13x1.4mm GP` | 358 | 358 | Normalized |
| 113 | A4 | `30X30X1.6 GP` | `30x30x1.60GI` | 130 | 79 | GP/GI Equivalent |
| 114 | A4 | `50X25X1.8 GP` | `50x25x1.80GI` | 100 | 76 | GP/GI Equivalent |
| 115 | A5 | `18X4 FLAT` | `18x4 Flat` | 0 | 0 | Exact |
| 116 | A5 | `20X3 FLAT` | `20x3 Flat` | 0 | 0 | Exact |
| 117 | A5 | `25X5 FLAT` | `25x5 Flat` | 0 | 0 | Exact |
| 118 | A5 | `30X3 FLAT` | `30x3 Flat` | 0 | 0 | Exact |
| 119 | A5 | `72X72X3 MS` | `72x72x3.00MS` | 0 | 23 | Normalized |
| 120 | A6 | `225X25X1.6 MS` | `225X25X1.6MM MS` | 30 | 3 | Normalized |
| 121 | A6 | `75X75X1.6 GP` | `75x75x1.60GI` | 35 | 10 | GP/GI Equivalent |
| 122 | A6 | `100X50X1.8 GP` | `100x50x1.80GI` | 55 | 51 | GP/GI Equivalent |
| 123 | A6 | `60X40X2 GP` | `60x40x2.00GI` | 50 | 29 | GP/GI Equivalent |
| 124 | A6 | `100X50X2 GP` | `100x50x2.00GI` | 42 | 42 | GP/GI Equivalent |
| 125 | A6 | `38X38X1.6 GP` | `38x38x1.60GI` | 50 | 50 | GP/GI Equivalent |
| 126 | A6 | `80X40X1.6 GP` | `80x40x1.60GI` | 50 | 8 | GP/GI Equivalent |
| 127 | A6 | `60X40X1.8 GP` | `60x40x1.80GI` | 150 | 97 | GP/GI Equivalent |
| 128 | A6 | `100X50X1.6 GP` | `100x50x1.60GI` | 80 | 59 | GP/GI Equivalent |
| 129 | A6 | `80X40X1.6 GP` | `80x40x1.60GI` | 80 | 6 | GP/GI Equivalent |
| 130 | A6 | `60x40x2 GP` | `60x40x2.00GI` | 80 | 5 | GP/GI Equivalent |
| 131 | A6 | `50X25X1.6 GP` | `50x25x1.60GI` | 250 | 213 | GP/GI Equivalent |
| 132 | A6 | `20X20X1MM GP` | `20x20x1mm GP` | 600 | 241 | Exact |
| 133 | A6 | `25X25X1.6 GP` | `25x25x1.60GI` | 400 | 348 | GP/GI Equivalent |
| 134 | A6 | `60X40X2 GP` | `60x40x2.00GI` | 150 | 122 | GP/GI Equivalent |
| 135 | A6 | `25X25X2 GP` | `25x25x2.00GI` | 525 | 404 | GP/GI Equivalent |
| 136 | A6 | `20X20X2 GP` | `20x20x2.00GI` | 320 | 266 | GP/GI Equivalent |
| 137 | A6 | `40X20X1.8 GP` | `40x20x1.80GI` | 90 | 71 | GP/GI Equivalent |
| 138 | A6 | `80X40X1.8 GP` | `80x40x1.80GI` | 98 | 71 | GP/GI Equivalent |
| 139 | A6 | `38X38X2 GP` | `38x38x2.00GI` | 256 | 251 | GP/GI Equivalent |
| 140 | A6 | `25X25X 0.8 GP` | `25x25x0.8mm GP` | 360 | 214 | Normalized |
| 141 | B1 | `80X40X2 GP` | `80x40x2.00GI` | 65 | 55 | GP/GI Equivalent |
| 142 | B1 | `100X50X2.5 GP` | `100x50x2.50GI` | 44 | 44 | GP/GI Equivalent |
| 143 | B1 | `80X40X1.4 GP` | `80x40x1.40GI` | 65 | 57 | GP/GI Equivalent |
| 144 | B1 | `72X72X2 GP` | `72x72x2.00 GI` | 40 | 22 | GP/GI Equivalent |
| 145 | B1 | `100X100X3 MS` | `100x100x3.00MS` | 20 | 16 | Normalized |
| 146 | B1 | `100X50X2.5 GP` | `100x50x2.50GI` | 40 | 31 | GP/GI Equivalent |
| 147 | B1 | `75X25X1.4 GP` | `75x25x1.40 GI` | 100 | 35 | GP/GI Equivalent |
| 148 | B2 | `75X75X1.8 GP` | `75x75x1.80GI` | 30 | 15 | GP/GI Equivalent |
| 149 | B2 | `72X72X2 GP` | `72x72x2.00 GI` | 40 | 22 | GP/GI Equivalent |
| 150 | B2 | `38X38X2.5 GP` | `38x38x2.50GI` | 20 | 15 | GP/GI Equivalent |
| 151 | B2 | `38X38X2.5 GP` | `38x38x2.50GI` | 152 | 152 | GP/GI Equivalent |
| 152 | B2 | `72X72X2.5 GP` | `72x72x2.50GI` | 15 | 15 | GP/GI Equivalent |
| 153 | B2 | `38X38X3MM MS` | `38x38x3mm MS` | 15 | 7 | Exact |
| 154 | B2 | `100X50X1.8 GP` | `100x50x1.80GI` | 40 | 0 | GP/GI Equivalent |
| 155 | B2 | `20X20X1.2 MS` | `20x20x1.20MS` | 40 | 33 | Normalized |
| 156 | B2 | `50X50X3 MS` | `50x50x3.00MS` | 40 | 21 | Normalized |
| 157 | B2 | `72X72X2.5 MS` | `72x72x2.50MS` | 3 | 3 | Normalized |
| 158 | B2 | `80X40X3 MS` | `80x40x3.00MS` | 13 | 13 | Normalized |
| 159 | B2 | `100X50X2 MS` | `100x50x2.00MS` | 6 | 6 | Normalized |
| 160 | B2 | `60X40X3 MS` | `60x40x3.00MS` | 0 | 4 | Normalized |
| 161 | B2 | `38X38X2.5 GP` | `38x38x2.50GI` | 0 | 2 | GP/GI Equivalent |
| 162 | B2 | `80X40X2.5 MS` | `80x40x2.50MS` | 0 | 1 | Normalized |
| 163 | B2 | `40X40X3 MS` | `40x40x3mm MS` | 60 | 57 | Normalized |
| 164 | B2 | `75X75X1.6 GP` | `75x75x1.60GI` | 60 | 16 | GP/GI Equivalent |
| 165 | B2 | `80X40X3 MS` | `80x40x3.00MS` | 31 | 31 | Normalized |
| 166 | B2 | `60X40X3 MS` | `60x40x3.00MS` | 41 | 41 | Normalized |
| 167 | B2 GROUND | `RED ROLL 1 FT` | `RED ROLL 1FT` | 0 | 0 | Normalized |
| 168 | B2 GROUND | `RED ROLL 1.5 FT` | `RED ROLL 1.5FT` | 0 | 0 | Normalized |
| 169 | B2 GROUND | `RED ROLL 2 FT` | `RED ROLL 2FT` | 0 | 0 | Normalized |
| 170 | B2 GROUND | `RED ROLL 2.5 FT` | `RED ROLL 2.5FT` | 0 | 0 | Normalized |
| 171 | B2 GROUND | `RED ROLL 3FT` | `RED ROLL 3FT` | 0 | 0 | Exact |
| 172 | B2 GROUND | `RED ROLL 4FT` | `RED ROLL 4FT` | 0 | 0 | Exact |
| 173 | B3 | `38X38X2 GP` | `38x38x2.00GI` | 80 | 80 | GP/GI Equivalent |
| 174 | B3 | `50X50X2 GP` | `50x50x2.00GI` | 130 | 110 | GP/GI Equivalent |
| 175 | B3 | `38X38X2 GP` | `38x38x2.00GI` | 261 | 258 | GP/GI Equivalent |
| 176 | B3 | `80X40X2 GP` | `80x40x2.00GI` | 196 | 132 | GP/GI Equivalent |
| 177 | B3 | `38X38X1.6 GP` | `38x38x1.60GI` | 250 | 135 | GP/GI Equivalent |
| 178 | B4 | `80X40X2 GP` | `80x40x2.00GI` | 125 | 125 | GP/GI Equivalent |
| 179 | B4 | `122x61x2 GP` | `122x61x2.00GI` | 36 | 36 | GP/GI Equivalent |
| 180 | B4 | `80X40X1.6 GP` | `80x40x1.60GI` | 60 | 12 | GP/GI Equivalent |
| 181 | B4 | `80X40X1.6 GP` | `80x40x1.60GI` | 73 | 72 | GP/GI Equivalent |
| 182 | B4 | `80X40X1.6 GP` | `80x40x1.60GI` | 73 | 57 | GP/GI Equivalent |
| 183 | B4 | `30X30X2 GP` | `30x30x2.00GI` | 257 | 219 | GP/GI Equivalent |
| 184 | B5 | `150X25X1.6 GP` | `150x25x1.60  GI` | 25 | 17 | GP/GI Equivalent |
| 185 | B5 | `50X50X1.4 GP` | `50x50x1.40GI` | 30 | 7 | GP/GI Equivalent |
| 186 | B5 | `225X25X1.6 GP` | `225x25x1.60   GI` | 15 | 7 | GP/GI Equivalent |
| 187 | B5 | `38X38X1.4 GP` | `38x38x1.40GI` | 150 | 118 | GP/GI Equivalent |
| 188 | B5 | `60X40X1.6 GP` | `60x40x1.60GI` | 120 | 95 | GP/GI Equivalent |
| 189 | B5 | `38X38X1.4 GP` | `38x38x1.40GI` | 180 | 134 | GP/GI Equivalent |
| 190 | B5 | `72X72X3 MS` | `72x72x3.00MS` | 44 | 24 | Normalized |
| 191 | D1 GROUND | `12MM ROUND BAR` | `12mm Round Bar` | 0 | 0 | Exact |
| 192 | D2 GROUND | `10X5 FLAT` | `10x5 Flat` | 200 | 0 | Exact |
| 193 | D2 GROUND | `10MM ROUND BAR` | `10mm Round Bar` | 200 | 0 | Exact |
| 194 | D2 GROUND | `8 MM ROUND BAR` | `8mm Round Bar` | 200 | 0 | Normalized |
| 195 | D2 GROUND | `40X5X FLAT` | `40x5 Flat` | 60 | 0 | Normalized |
| 196 | D2 GROUND | `25X5 FLAT` | `25x5 Flat` | 200 | 0 | Exact |
| 197 | D2 GROUND | `50X5 FLAT` | `50x5 Flat` | 100 | 0 | Exact |
| 198 | D2 GROUND | `20X5 FLAT` | `20x5 Flat` | 250 | 0 | Exact |
| 199 | D2 GROUND | `20 ROUND BAR` | `20mm Round Bar` | 50 | 0 | Normalized |
| 200 | D2 GROUND | `10X10 SQ BAR` | `10x10 Sq Bar` | 1000 | 0 | Exact |
| 201 | D2 GROUND | `12X12 SQ BAR` | `12x12 Sq Bar` | 500 | 0 | Exact |
| 202 | D2 GROUND | `12X3 FLAT` | `12x3 Flat` | 250 | 0 | Exact |
| 203 | D2 GROUND | `60X60X4 MS` | `60x60x4mm ms` | 0 | 2 | Normalized |
| 204 | D2 GROUND | `50X50X4 MS` | `50x50x4.00MS` | 0 | 21 | Normalized |
| 205 | D2 GROUND | `80X40X4 MS` | `80x40x4.00MS` | 0 | 12 | Normalized |
| 206 | D2 GROUND | `60X40X4 MS` | `60x40x4.00MS` | 0 | 15 | Normalized |
| 207 | D2 GROUND | `150X10 FLAT` | `150x10mm flat` | 0 | 7 | Normalized |
| 208 | D2 GROUND | `250X8 FLAT` | `250x8mm flat` | 0 | 19 | Normalized |
| 209 | D2 GROUND | `125X8 FLAT` | `125x8mm flat` | 0 | 9 | Normalized |
| 210 | D2 GROUND | `65X8 FLAT` | `65x8 flat` | 0 | 2 | Exact |
| 211 | D2 GROUND | `125X10 FLAT` | `125x10mm flat` | 0 | 6 | Normalized |
| 212 | D3 GROUND | `100X50X2 MS` | `100x50x2.00MS` | 0 | 1 | Normalized |
| 213 | D3 GROUND | `100X50X3 MS` | `100x50x3.00MS` | 0 | 3 | Normalized |
| 214 | D3 GROUND | `75X6 FLAT` | `75x6 Flat` | 0 | 0 | Exact |
| 215 | D3 GROUND | `12X5 FLAT` | `12x5 Flat` | 0 | 0 | Exact |
| 216 | D3 GROUND | `16 ROUND BAR` | `16mm Round Bar` | 0 | 0 | Normalized |
| 217 | E2 GROUND OFFICE SIDE | `72X72X2 GP` | `72x72x2.00 GI` | 75 | 35 | GP/GI Equivalent |
| 218 | E2 GROUND OFFICE SIDE | `100X100X2 GP` | `100x100x2.00GI` | 75 | 47 | GP/GI Equivalent |
| 219 | G7 OUT SIDE | `8X4X16MM ECO PRO` | `8x4x16mm    Eco Pro` | 0 | 43 | Normalized |
| 220 | G7 OUT SIDE | `8X4X18MM ECO PRO` | `8x4x18mm    Eco Pro` | 0 | 27 | Normalized |
| 221 | G7 OUT SIDE | `8X4X25MM ECO PRO` | `8x4x25mm    Eco pro` | 0 | 11 | Normalized |
| 222 | AMUL GROUND | `8X4X8MM ECO PRO` | `8x4x8mm      Eco Pro` | 0 | 121 | Normalized |
| 223 | AMUL GROUND | `8X4X10MM ECO PRO` | `8x4x10mm    Eco Pro` | 0 | 150 | Normalized |
| 224 | AMUL GROUND | `8X4X12MM ECO PRO` | `8x4x12mm    Eco Pro` | 0 | 37 | Normalized |
| 225 | AMUL GROUND | `8X4X16MM ECO PRO` | `8x4x16mm    Eco Pro` | 0 | 65 | Normalized |
| 226 | AMUL GROUND | `8X4X18MM ECO PRO` | `8x4x18mm    Eco Pro` | 0 | 88 | Normalized |
| 227 | AMUL GROUND | `8X4X25MM ECO PRO` | `8x4x25mm    Eco pro` | 0 | 46 | Normalized |
| 228 | AMUL 1ST ROW | `100X100X2 MS` | `100x100x2.00MS` | 24 | 15 | Normalized |
| 229 | AMUL 1ST ROW | `80X40x2 GP` | `80x40x2.00GI` | 110 | 91 | GP/GI Equivalent |
| 230 | AMUL 1ST ROW | `122X61X5 MS` | `122x61x5.00MS` | 110 | 30 | Normalized |
| 231 | AMUL 1ST ROW | `150X150X3 MS` | `150x150x3.00MS` | 110 | 10 | Normalized |
| 232 | AMUL 1ST ROW | `145X82X5 MS` | `145x82x5.00MS` | 12 | 12 | Normalized |
| 233 | AMUL 1ST ROW | `72X72X4 MS` | `72x72x4.00MS` | 12 | 14 | Normalized |
| 234 | AMUL 2ND ROW | `38X38X2 GP` | `38x38x2.00GI` | 220 | 214 | GP/GI Equivalent |
| 235 | AMUL 2ND ROW | `100X100X2 GP` | `100x100x2.00GI` | 51 | 31 | GP/GI Equivalent |
| 236 | AMUL 2ND ROW | `100X50X2 MS` | `100x50x2.00MS` | 51 | 51 | Normalized |
| 237 | AMUL 2ND ROW | `100X50X4 MS` | `100x50x4.00MS` | 100 | 45 | Normalized |
| 238 | AMUL 2ND ROW | `100X50X3 MS` | `100x50x3.00MS` | 100 | 20 | Normalized |
| 239 | AMUL 2ND ROW | `100X100X5 MS` | `100x100x5.00MS` | 100 | 15 | Normalized |
| 240 | AMUL 2ND ROW | `145X82X3 MS` | `145x82x3.00MS` | 100 | 24 | Normalized |
| 241 | AMUL 2ND ROW | `150X150X4 MS` | `150x150x4.00MS` | 100 | 7 | Normalized |
| 242 | AMUL 3RD ROW | `60X60X4 MS` | `60x60x4mm ms` | 48 | 27 | Normalized |
| 243 | AMUL 3RD ROW | `72X72X1.6 MS` | `72x72x1.60MS` | 48 | 21 | Normalized |
| 244 | AMUL 3RD ROW | `72X72x1.6 MS` | `72x72x1.60MS` | 50 | 15 | Normalized |
| 245 | AMUL 3RD ROW | `50X50X1.6 MS` | `50x50x1.60MS` | 50 | 18 | Normalized |
| 246 | AMUL 3RD ROW | `60X40X1.6 MS` | `60x40x1.60MS` | 50 | 39 | Normalized |
| 247 | AMUL 3RD ROW | `60X40X1.6 GP` | `60x40x1.60GI` | 100 | 81 | GP/GI Equivalent |
| 248 | AMUL 3RD ROW | `122X61X3 MS` | `122x61x3.00MS` | 46 | 44 | Normalized |
| 249 | AMUL 3RD ROW | `172X92X4 MS` | `172x92x4.00MS` | 38 | 6 | Normalized |
| 250 | AMUL 3RD ROW | `100X50X5 MS` | `100x50x5.00MS` | 38 | 21 | Normalized |
| 251 | AMUL 3RD ROW | `80X40X3 MS` | `80x40x3.00MS` | 53 | 38 | Normalized |
| 252 | AMUL 3RD ROW | `145X82X4 MS` | `145x82x4.00MS` | 53 | 15 | Normalized |
| 253 | AMUL 3RD ROW | `150X150X4 MS` | `150x150x4.00MS` | 15 | 12 | Normalized |
| 254 | AMUL 3RD ROW | `60X60X4 MS` | `60x60x4mm ms` | 15 | 8 | Normalized |
| 255 | AMUL 3RD ROW | `200X100X4 MS` | `200X100X4.00MS` | 0 | 4 | Normalized |
| 256 | AMUL 3RD ROW | `145X82X4 MS` | `145x82x4.00MS` | 0 | 1 | Normalized |
| 257 | AMUL 3RD ROW | `150X150X4 MS` | `150x150x4.00MS` | 0 | 1 | Normalized |
| 258 | AMUL 3RD ROW | `60X40X4 MS` | `60x40x4.00MS` | 0 | 50 | Normalized |
| 259 | AMUL 3RD ROW | `60X60X4 MS` | `60x60x4mm ms` | 0 | 8 | Normalized |
| 260 | AMUL 3RD ROW | `172X92X5 MS` | `172x92x5.00MS` | 12 | 4 | Normalized |
| 261 | AMUL 3RD ROW | `132X132X4 MS` | `132x132x4.00MS` | 0 | 9 | Normalized |
| 262 | AMUL 3RD ROW | `100X100X4 MS` | `100x100x4.00MS` | 25 | 9 | Normalized |
| 263 | AMUL 3RD ROW | `100X100X3 MS` | `100x100x3.00MS` | 25 | 4 | Normalized |
| 264 | AMUL 3RD ROW | `145X82X4 MS` | `145x82x4.00MS` | 25 | 2 | Normalized |
| 265 | AMUL 3RD ROW | `80X40X3 MS` | `80x40x3.00MS` | 20 | 20 | Normalized |
| 266 | AMUL 4TH ROW | `100X50X2 GP` | `100x50x2.00GI` | 50 | 43 | GP/GI Equivalent |
| 267 | AMUL 4TH ROW | `50X50X1.2 GP` | `50x50x1.2mm GP` | 75 | 88 | Normalized |
| 268 | AMUL 4TH ROW | `100X50X2 GP` | `100x50x2.00GI` | 99 | 29 | GP/GI Equivalent |
| 269 | AMUL 4TH ROW | `145X82X2 GP` | `145x82x2.00GI` | 25 | 1 | GP/GI Equivalent |
| 270 | AMUL 4TH ROW | `100X100X3 MS` | `100x100x3.00MS` | 25 | 7 | Normalized |
| 271 | AMUL 4TH ROW | `145X82X2 GP` | `145x82x2.00GI` | 25 | 9 | GP/GI Equivalent |
| 272 | AMUL NEW RACK | `60X40X1.6 MS` | `60x40x1.60MS` | 150 | 53 | Normalized |
| 273 | AMUL NEW RACK | `60X40X2 GP` | `60x40x2.00GI` | 90 | 47 | GP/GI Equivalent |
| 274 | AMUL NEW RACK | `100X50X2 GP` | `100x50x2.00GI` | 90 | 29 | GP/GI Equivalent |
| 275 | AMUL NEW RACK | `60X40X1.6 GP` | `60x40x1.60GI` | 120 | 50 | GP/GI Equivalent |
| 276 | AMUL NEW RACK | `25X25X1.6 GP` | `25x25x1.60GI` | 120 | 35 | GP/GI Equivalent |
| 277 | AMUL NEW RACK | `72X72X2 GP` | `72x72x2.00 GI` | 25 | 7 | GP/GI Equivalent |
| 278 | AMUL NEW RACK | `72X72X2 GP` | `72x72x2.00 GI` | 18 | 12 | GP/GI Equivalent |
| 279 | AMUL NEW RACK | `38X38X1.8 GP` | `38x38x1.80GI` | 48 | 60 | GP/GI Equivalent |
| 280 | AMUL NEW RACK | `72X72X2 GP` | `72x72x2.00 GI` | 48 | 17 | GP/GI Equivalent |

## All 350 Unmatched Product Names

| # | Location.xlsx Name | Locations | Total Cap | Total Qty | Closest Price List Suggestion | Match % |
| :--- | :--- | :--- | :---: | :---: | :--- | :---: |
| 1 | `100 GI B CLASS` | AMUL 4TH ROW | 25 | 5 | `GI Bclass` | 78% |
| 2 | `100 GI ROUND 2MM` | AMUL 3RD ROW | 26 | 19 | `10mm Round Bar` | 60% |
| 3 | `100 GI ROUND C CLASS` | AMUL 4TH ROW | 25 | 8 | `GI c class` | 67% |
| 4 | `100X100X2 TATA` | B2 | 8 | 7 | `100x10 Flat` | 72% |
| 5 | `100X100X2.6 GP` | E2 GROUND OFFICE SIDE | 47 | 47 | `100x100x2.00GI` | 79% |
| 6 | `100X100X2.6 MS` | AMUL 4TH ROW | 50 | 25 | `100x100x2.00MS` | 86% |
| 7 | `100X100X6 ANGLE` | D3 GROUND | 48 | 48 | `100X100X6mm L` | 79% |
| 8 | `100X100X6 GI ANGLE` | AMUL NEW RACK | 65 | 40 | `100X100X6mm L` | 71% |
| 9 | `100X20FT FLAT` | A5 | 0 | 1 | `100x10 Flat` | 83% |
| 10 | `100X50X 1.6 GP OLD STOCK` | A6 | 360 | 1 | `100x50x1.60GI` | 59% |
| 11 | `100X50X GI I.BIM` | AMUL NEW RACK | 35 | 30 | `100x50x1.60GI` | 62% |
| 12 | `100X50X1.4` | B2 | 28 | 0 | `100x50x1.60GI` | 78% |
| 13 | `100X50X1.4 GP` | AMUL 1ST ROW | 100 | 66 | `100x25x1.40 GI` | 81% |
| 14 | `100X50X1.4 TATA` | B2 | 1 | 1 | `100x25x1.40 GI` | 69% |
| 15 | `100X50X1.8 TATA` | B1 | 40 | 25 | `100x50x1.80GI` | 71% |
| 16 | `100X50X18 CHANAL` | D3 GROUND | 0 | 0 | `100x50x1.80GI` | 62% |
| 17 | `100X50X2 GP TATA` | A6, AMUL 4TH ROW | 70 | 70 | `100x50x2.00GI` | 62% |
| 18 | `100X50X2.4 GP` | D3 GROUND | 200 | 193 | `100x50x2.00GI` | 77% |
| 19 | `100X50X2.6 GP` | E2 GROUND OFFICE SIDE, AMUL 3RD ROW | 101 | 39 | `100x50x1.60GI` | 77% |
| 20 | `100X50X2.6 MS` | A1 | 35 | 28 | `100x50x1.60MS` | 85% |
| 21 | `100X50X20 FT CHANAL` | D1 GROUND | 0 | 0 | `100x25x2.00  GI` | 59% |
| 22 | `100X50X20 FT I.BIM` | AMUL GROUND | 0 | 57 | `100x25x2.00  GI` | 67% |
| 23 | `100X50X6 GI CHANAL` | AMUL NEW RACK | 36 | 30 | `100x50x1.60GI` | 65% |
| 24 | `10FT GEOROOF 0.45 RED` | G7 OUT SIDE | 150 | 219 | `10ft. Georoof (georoof 0.35mm red)` | 73% |
| 25 | `10FT GEOROOF 0.47 RED` | C4 | 100 | 92 | `10ft. Georoof (georoof 0.35mm red)` | 69% |
| 26 | `10FT GEOROOF LINER  GREY 0.35` | AMUL GROUND | 150 | 53 | `10ft. Georoof liner seet grey (georoof 0.35mm liner grey)` | 67% |
| 27 | `10FT GEOROOF LINER  WHITE 0.35` | C4 | 100 | 11 | `10ft. Georoof liner seet white (georoof 0.35mm liner white)` | 67% |
| 28 | `10FT JSW SHEET 0.45` | G7 OUT SIDE | 150 | 116 | `10ft JSW(0.45)C+ (jsw c+ 0.45mm)` | 59% |
| 29 | `10FT TATA BLUE 0.47` | AMUL GROUND | 100 | 15 | `TATA Blue Ridge` | 59% |
| 30 | `10FT TATA GREEN 0.47` | AMUL GROUND | 100 | 44 | `10ft TATA Red(0.47) (TATA RED 0.47mm)` | 63% |
| 31 | `10FT TATA RED 0.47` | G7 OUT SIDE | 150 | 35 | `10ft TATA Red(0.47) (TATA RED 0.47mm)` | 65% |
| 32 | `10FT TATA TILES RED` | D3 GROUND | 50 | 30 | `10ft TATA TILE (TATA TILE red)` | 73% |
| 33 | `10FT UPVC BROWN` | AG-9 | 70 | 28 | `10mm Round Bar` | 48% |
| 34 | `10FT UPVC GREY` | AG-9 | 70 | 30 | `10ft Bamboo UPVC grey (Grey  upvc bamboo)` | 51% |
| 35 | `10FT UPVC RED` | AG-9 | 70 | 51 | `10ft Polycarbonate AC profile` | 48% |
| 36 | `12 OD 1.400` | A4 | 90 | 90 | `25 (1.40mm)` | 55% |
| 37 | `12 OD CRC 1.400` | A4 | 60 | 60 | `12 Round CRC` | 67% |
| 38 | `12 OD CRC 1.800` | A4 | 400 | 400 | `12 Round CRC (1.8 kg)` | 72% |
| 39 | `12 OD CRC 2.600` | A4 | 143 | 143 | `12 Round CRC (2.6 kg)` | 72% |
| 40 | `12 ROUND CRC 2.600` | A4 | 40 | 35 | `12 Round CRC (2.6 kg)` | 82% |
| 41 | `125 GI C CLASS` | AMUL NEW RACK | 20 | 8 | `GI c class` | 83% |
| 42 | `125 GI ROUND 2 MM` | AMUL 4TH ROW | 25 | 14 | `12 Round CRC` | 62% |
| 43 | `125 GI ROUND 2MM` | AMUL 3RD ROW | 26 | 7 | `12 Round CRC` | 64% |
| 44 | `125 GI ROUND PIPE 3MM` | AMUL 4TH ROW | 23 | 5 | `12 Round CRC` | 55% |
| 45 | `125X20 FT FLAT` | A5 | 0 | 6 | `25x10 Flat` | 75% |
| 46 | `125X65X 20FT C CHANAL` | AMUL GROUND | 0 | 16 | `C Channel 125x65 (20ft)` | 50% |
| 47 | `125X6X20FT FLAT` | AMUL 1ST ROW | 0 | 23 | `25x6 Flat` | 75% |
| 48 | `125X70X 20FT I.BIM` | AMUL GROUND | 0 | 15 | `5inch I Beam 125x70 20ft` | 52% |
| 49 | `125X8X20FT FLAT` | AMUL 1ST ROW | 0 | 12 | `25x8 Flat` | 75% |
| 50 | `12FT GEOROOF 0.45 RED` | C4, AMUL GROUND | 300 | 254 | `12ft georoof (georoof 0.35mm red)` | 74% |
| 51 | `12FT GEOROOF 0.47 RED` | G7 OUT SIDE | 150 | 109 | `12ft georoof (georoof 0.35mm red)` | 70% |
| 52 | `12FT GEOROOF LINER  GREY 0.35` | AMUL GROUND | 150 | 47 | `12ft georoof liner seet grey (georoof 0.35mm liner grey)` | 68% |
| 53 | `12FT GEOROOF LINER  WHITE 0.35` | C4, AMUL GROUND | 250 | 41 | `12ft georoof liner seet white (georoof 0.35mm liner white)` | 68% |
| 54 | `12FT JST SHEET 0.45` | G7 OUT SIDE | 150 | 100 | `12ft JSW(0.45)C+ (jsw c+ 0.45mm)` | 55% |
| 55 | `12FT TATA BLUE 0.47` | AMUL GROUND | 100 | 40 | `TATA Blue Ridge` | 59% |
| 56 | `12FT TATA GREEN 0.47` | AMUL GROUND | 100 | 3 | `12ft TATA Red(0.47) (TATA RED 0.47mm)` | 63% |
| 57 | `12FT TATA RED 0.47` | G7 OUT SIDE | 150 | 44 | `12ft TATA Red(0.47) (TATA RED 0.47mm)` | 65% |
| 58 | `12FT TATA TILES RED` | D3 GROUND | 50 | 30 | `12ft TATA TILE (TATA TILE red)` | 73% |
| 59 | `12FT UPVC BROWN` | AG-9 | 100 | 26 | `12mm Round Bar` | 48% |
| 60 | `12FT UPVC RED` | AG-9 | 100 | 51 | `Bamboo UPVC Profile Ridges` | 46% |
| 61 | `12X12 OD CRC 2.200` | A4 | 87 | 87 | `12x12crc (2.6 kg)` | 63% |
| 62 | `12X12 SQ BAR OLD` | D2 GROUND | 200 | 0 | `12x12 Sq Bar` | 86% |
| 63 | `12X12X CRC 1.800` | A4 | 98 | 98 | `12x12x10` | 67% |
| 64 | `12X12X CRC 2.600` | A4 | 188 | 188 | `12x12crc (2.6 kg)` | 73% |
| 65 | `14.4FT UPVC RED` | AG-9 | 100 | 49 | `14.4ft Bamboo UPVC Red (Red UPVC Sheets bamboo)` | 48% |
| 66 | `145X82X2 GP OLD STOCK` | A6 | 0 | 3 | `145x82x2.00GI` | 53% |
| 67 | `14FT GEOROOF 0.47 RED` | B4 | 150 | 104 | `12ft georoof (georoof 0.35mm red)` | 67% |
| 68 | `14FT GEOROOF LINER  WHITE 0.35` | AMUL GROUND | 150 | 50 | `14ft georoof liner seet white (georoof 0.35mm liner white)` | 68% |
| 69 | `14FT GEOROOF LINER GREY 0.35` | AMUL GROUND | 150 | 44 | `14ft georoof (georoof 0.45mm)` | 67% |
| 70 | `14FT JSW SHEET  0.45` | G7 OUT SIDE | 150 | 93 | `14ft JSW(0.45)C+ (jsw c+ 0.45mm)` | 62% |
| 71 | `14FT TATA BLUE 0.47` | B4 | 50 | 24 | `TATA Blue Ridge` | 59% |
| 72 | `14FT TATA GREEN 0.47` | B4 | 50 | 32 | `14ft TATA Red(0.47) (TATA RED 0.47mm)` | 63% |
| 73 | `14FT TATA RED 0.47` | G7 OUT SIDE | 150 | 103 | `14ft TATA Red(0.47) (TATA RED 0.47mm)` | 65% |
| 74 | `14FT TATA TILES RED` | AMUL GROUND | 150 | 24 | `14ft TATA TILE (TATA TILE red)` | 73% |
| 75 | `14FT UPVC GREY` | AG-9 | 100 | 53 | `14.4ft Bamboo UPVC grey (Grey  upvc bamboo)` | 49% |
| 76 | `15 GI 2MM Round Pipe` | A1 | 16 | 45 | `12mm Round Bar` | 65% |
| 77 | `15 GI B-CLASS` | A4 | 70 | 28 | `GI Bclass` | 82% |
| 78 | `15 GI ROUND 1.6` | A3 | 150 | 144 | `15mm Gi 1.6mmA` | 62% |
| 79 | `15 GI ROUND 1.6MM` | A3 | 328 | 328 | `15mm Gi 1.6mmA` | 71% |
| 80 | `15 GI ROUND A-CLASS` | A4 | 150 | 150 | `GI c class` | 62% |
| 81 | `15 GI ROUND C-CLASS` | A4 | 25 | 11 | `12 Round CRC` | 65% |
| 82 | `15 GI ROUND LAXMI` | A3 | 100 | 25 | `10mm Round Bar` | 58% |
| 83 | `15 GI ROUND PIPE 1.6` | A3 | 130 | 57 | `12 Round CRC (1.8 kg)` | 54% |
| 84 | `15 MS ROUND MS GAS PIPE` | A3 | 130 | 105 | `10mm Round Bar` | 54% |
| 85 | `150 GI B CLASS` | AMUL NEW RACK | 14 | 4 | `GI Bclass` | 78% |
| 86 | `150 GI C CLASS` | AMUL NEW RACK | 14 | 4 | `GI c class` | 83% |
| 87 | `150 GI ROUND 2 MM` | AMUL 4TH ROW | 23 | 17 | `15mm GI 2mm A` | 60% |
| 88 | `150 GI ROUND B CLASS` | AMUL 4TH ROW | 23 | 1 | `10mm Round Bar` | 65% |
| 89 | `150 GI ROUND C CLASS` | AMUL 4TH ROW | 23 | 1 | `GI c class` | 67% |
| 90 | `150X10X20FT FLAT` | AMUL 1ST ROW | 0 | 8 | `50x10 Flat` | 77% |
| 91 | `150X12X20FT FLAT` | AMUL 1ST ROW | 0 | 3 | `50x10 Flat` | 77% |
| 92 | `150X6X20FT FLAT` | AMUL 1ST ROW | 0 | 21 | `50x6 Flat` | 75% |
| 93 | `150X75X 20FT C CHANAL` | AMUL GROUND | 0 | 10 | `C Channel 150x75 (20ft)` | 50% |
| 94 | `150x75x 20FT I.BIM` | AMUL GROUND | 0 | 19 | `150x25x1.60  GI` | 55% |
| 95 | `150X8X 20FT FLAT` | D3 GROUND | 0 | 21 | `50x8 Flat` | 72% |
| 96 | `15X6X FLAT` | A2 | 100 | 58 | `25x6 Flat` | 84% |
| 97 | `16FT GEOROOF 0.47 RED` | B4 | 150 | 100 | `12ft georoof (georoof 0.35mm red)` | 67% |
| 98 | `16FT JSW SHEET 0.45` | B4 | 150 | 98 | `16ft JSW(0.45)C+ (jsw c+ 0.45mm)` | 59% |
| 99 | `16FT TATA RED 0.47` | B4 | 150 | 103 | `16ft TATA Red(0.47) (TATA RED 0.47mm)` | 65% |
| 100 | `16FT TATA TILES RED` | AMUL GROUND | 0 | 6 | `10ft TATA TILE (TATA TILE red)` | 69% |
| 101 | `16MM POLISH BAR` | A4 | 200 | 75 | `10mm polish bar` | 93% |
| 102 | `16X16X SQ BAR` | D3 GROUND | 0 | 0 | `16x16 Sq Bar` | 96% |
| 103 | `18FT GEOROOF 0.47 RED` | B4 | 150 | 78 | `8ft Georoof Red Ridges` | 70% |
| 104 | `18FT JSW SHEET 0.45` | B4 | 150 | 66 | `18ft JSW(0.45)C+ (jsw c+ 0.45mm)` | 59% |
| 105 | `18FT TATA RED 0.47` | B4 | 150 | 30 | `18ft TATA Red(0.47) (TATA RED 0.47mm)` | 65% |
| 106 | `20 GI B-CLASS` | A4 | 50 | 25 | `GI Bclass` | 82% |
| 107 | `20 GI ROUND 1.6MM` | A3 | 100 | 84 | `20mm Round Bar` | 58% |
| 108 | `20 GI ROUND 2MM` | A3 | 90 | 78 | `20mm Round Bar` | 62% |
| 109 | `20 GI ROUND PIPE 1.6` | A2 | 75 | 55 | `12 Round CRC (1.8 kg)` | 54% |
| 110 | `20 OD 2.200` | A4 | 70 | 65 | `20 Lloyd(2.00mm)` | 67% |
| 111 | `20 OD 2.400 CRC` | A4 | 65 | 65 | `20x20crc` | 61% |
| 112 | `20 OD 3.00 CRC` | A4 | 130 | 114 | `12 Round CRC` | 62% |
| 113 | `20 OD 3.800 CRC` | A4 | 55 | 47 | `12 Round CRC` | 59% |
| 114 | `20 OD 4.100 CRC` | A4 | 70 | 70 | `12 Round CRC` | 59% |
| 115 | `20 OD 5.800` | A4 | 75 | 75 | `20 Lloyd(2.00mm)` | 59% |
| 116 | `20 OD CRC 1.400` | A4 | 70 | 70 | `12 Round CRC (1.8 kg)` | 61% |
| 117 | `20 OD CRC 4.00` | A4 | 136 | 136 | `12 Round CRC` | 62% |
| 118 | `20 OD MS 4.600` | A3 | 150 | 140 | `20 Lloyd(2.00mm)` | 53% |
| 119 | `20 OD MS 5.200` | A3 | 42 | 5 | `20 Lloyd(2.00mm)` | 53% |
| 120 | `20 OD MS 5.600` | A3 | 263 | 263 | `20 Lloyd(2.00mm)` | 53% |
| 121 | `200X100X 20FT I.BIM` | AMUL GROUND | 0 | 9 | `100x100x2.00GI` | 61% |
| 122 | `200X100X5 MS` | AMUL 1ST ROW | 12 | 5 | `100x100x2.50MS` | 77% |
| 123 | `200X10X19FT FLAT` | AMUL 1ST ROW | 0 | 2 | `200x10mm flat` | 76% |
| 124 | `200X10X20FT FLAT` | AMUL 1ST ROW | 0 | 13 | `200x10mm flat` | 76% |
| 125 | `200X12X20FT FLAT` | AMUL 1ST ROW | 0 | 13 | `200x10mm flat` | 76% |
| 126 | `200X6X20FT FLAT` | AMUL 1ST ROW | 0 | 20 | `20x6 Flat` | 75% |
| 127 | `200X75X 20FT C CHANAL` | AMUL GROUND | 0 | 9 | `C Channel 200x75 (20ft)` | 50% |
| 128 | `200X8X20FT FLAT` | AMUL 1ST ROW | 0 | 14 | `200x8mm flat` | 74% |
| 129 | `20FT GEOROOF 0.47 RED` | B4 | 150 | 68 | `12ft georoof (georoof 0.35mm red)` | 67% |
| 130 | `20FT JSW SHEET 0.45` | B4 | 150 | 55 | `20ft JSW(0.45)C+ (jsw c+ 0.45mm)` | 59% |
| 131 | `20FT TATA RED 0.47` | B4 | 150 | 37 | `20ft TATA Red(0.47) (TATA RED 0.47mm)` | 65% |
| 132 | `20MM Polish Bar 12ft` | A1 | 120 | 59 | `10mm polish bar` | 80% |
| 133 | `20MM ROD` | E2 GROUND OFFICE SIDE | 47 | 8 | `20mm Round Bar` | 73% |
| 134 | `20X20X 3.800 CRC` | A4 | 100 | 100 | `20x20crc` | 67% |
| 135 | `20x20x 5.200 CRC` | A4 | 30 | 30 | `20x20crc` | 67% |
| 136 | `20X20X 5.600` | A4 | 35 | 21 | `20x20x1.60GI` | 75% |
| 137 | `20X20X CRC 3.400` | A4 | 30 | 30 | `20x20crc` | 67% |
| 138 | `20X20X0.8 GP` | B5 | 1500 | 884 | `20x20x.8mm GP` | 88% |
| 139 | `20X20X0.8 MS` | AMUL 3RD ROW | 3000 | 77 | `20x20x.8MS` | 91% |
| 140 | `20X20X2 TATA` | B2 | 40 | 40 | `20x20x2mm MS` | 67% |
| 141 | `20X20X3.400 ROUND PIPE` | A4 | 80 | 80 | `20x20x1.40GI` | 59% |
| 142 | `20X6 FLAT 20/18 FT` | A3 | 100 | 11 | `20x6 Flat` | 67% |
| 143 | `22FT GEOROOF 0.47 RED` | AMUL GROUND | 150 | 42 | `12ft georoof (georoof 0.35mm red)` | 67% |
| 144 | `22FT JSW SHEET 0.45` | AMUL GROUND | 150 | 37 | `22ft jsw (0.45)c+ (jsw c+ 0.45mm)` | 58% |
| 145 | `22FT TATA RED 0.47` | AMUL GROUND | 150 | 51 | `22ft TATA Red(0.47) (TATA RED 0.47mm)` | 65% |
| 146 | `240X120X5 MS` | AMUL 1ST ROW | 12 | 3 | `40x20x2.50MS` | 75% |
| 147 | `24FT TATA RED 0.47` | AMUL GROUND | 150 | 43 | `24ft TATA Red(0.47) (TATA RED 0.47mm)` | 65% |
| 148 | `25 GI B-CLASS` | A4 | 40 | 18 | `GI Bclass` | 82% |
| 149 | `25 GI C-CLASS` | A4 | 55 | 40 | `GI c class` | 78% |
| 150 | `25 GI ROUND PIPE 2MM` | B3 | 60 | 20 | `25 Round CRC` | 56% |
| 151 | `25 MM POLISH BAR` | A4 | 75 | 65 | `12mm polish bar` | 90% |
| 152 | `25 OD 3.00` | A4 | 74 | 74 | `25 Lloyd(2.00mm)` | 62% |
| 153 | `25 OD 3.200` | A4 | 30 | 14 | `25 Lloyd(2.00mm)` | 59% |
| 154 | `25 OD 3.600` | A4 | 88 | 88 | `25 Lloyd(2.00mm)` | 59% |
| 155 | `25 OD 3.800 CRC` | A4 | 51 | 51 | `25 Round CRC` | 67% |
| 156 | `25 OD MS 5.600` | A2 | 93 | 2 | `25 C Class(5.00mm)` | 56% |
| 157 | `25 OD MS 7.600` | A2 | 186 | 134 | `25 Lloyd(2.00mm)` | 53% |
| 158 | `25 ROUND PIPE` | B2 | 150 | 107 | `25 Round CRC` | 72% |
| 159 | `25 ROUND PIPE 1.4` | B2 | 40 | 49 | `25 Round CRC` | 62% |
| 160 | `25 ROUND PIPE 2MM` | B1 | 200 | 115 | `25 Round CRC` | 62% |
| 161 | `250 MS ROUND PIPE` | AMUL NEW RACK | 0 | 4 | `20mm Round Bar` | 65% |
| 162 | `250X10X20FT FLAT` | AMUL 1ST ROW | 0 | 10 | `25x10 Flat` | 77% |
| 163 | `250X12X20FT FLAT` | AMUL 1ST ROW | 0 | 10 | `25x10 Flat` | 77% |
| 164 | `250X20 FT FLAT 16MM` | D6 GROUND | 0 | 8 | `250x10mm flat` | 63% |
| 165 | `25X12 FLAT` | D3 GROUND | 0 | 0 | `25x10 Flat` | 90% |
| 166 | `25X25 CRC 5.600` | A4 | 66 | 66 | `25x25crc (5.6 kg)` | 75% |
| 167 | `25X25X 3.200` | A4 | 30 | 18 | `25x25x3.00 MS` | 80% |
| 168 | `25X25X SQ BAR 20FT` | A3 | 80 | 43 | `25x25 Sq Bar` | 80% |
| 169 | `25X25X1.4 CRC` | A4 | 40 | 40 | `25x25crc` | 76% |
| 170 | `25X25X1.6 CRC` | A3 | 90 | 61 | `250x25x1.6 GI` | 77% |
| 171 | `25X25X1.8 TATA` | B1 | 44 | 44 | `25x25x1.80GI` | 69% |
| 172 | `25X25X2 GP TATA` | A6 | 250 | 195 | `25x25x1.2mm GP` | 69% |
| 173 | `25X25X2.2 MS KD` | A2 | 100 | 86 | `25x25x2.00 MS` | 79% |
| 174 | `25X25X2.6 MS` | A3 | 100 | 89 | `25x25x1.60 MS` | 88% |
| 175 | `25X25X3 ANGLE` | D3 GROUND | 0 | 0 | `25X25X3mmL` | 70% |
| 176 | `25X25X5 ANGLE` | D3 GROUND | 0 | 0 | `25X25X5mm L` | 75% |
| 177 | `25X5 GI FLAT` | AMUL NEW RACK | 140 | 34 | `25x5 Flat` | 86% |
| 178 | `2X2X3MM 6FT CHAINLINK` | D1 GROUND | 0 | 3 | `20X20X3mm L` | 56% |
| 179 | `300 MS ROUND PIPE` | AMUL NEW RACK | 0 | 1 | `10mm Round Bar` | 58% |
| 180 | `300X10X 10FT FLAT` | D3 GROUND | 0 | 10 | `300x10mm flat` | 73% |
| 181 | `300X10X 8FT FLAT` | D3 GROUND | 0 | 7 | `300x10mm flat` | 76% |
| 182 | `300X10X20FT FLAT` | AMUL 1ST ROW | 0 | 7 | `300x10mm flat` | 76% |
| 183 | `300X12X20FT FLAT` | AMUL 1ST ROW | 0 | 11 | `300x10mm flat` | 76% |
| 184 | `30X10 FLAT` | D2 GROUND | 30 | 0 | `40x10 Flat` | 90% |
| 185 | `30X30X2 TATA` | B2 | 6 | 8 | `30x3 Flat` | 67% |
| 186 | `32 GI B-CLASS` | A4 | 20 | 10 | `GI Bclass` | 82% |
| 187 | `32 GI ROUND 1.6` | B5 | 60 | 60 | `12 Round CRC` | 59% |
| 188 | `32 GI ROUND PIPE 1.4MM` | B3 | 100 | 91 | `12 Round CRC (1.8 kg)` | 51% |
| 189 | `32 OD 5.200 CRC` | A4 | 39 | 39 | `12 Round CRC` | 59% |
| 190 | `32 OD MS 5.400` | A3 | 63 | 7 | `32 C Class(5.00mm)` | 56% |
| 191 | `32 OD MS 7.400` | A3 | 50 | 49 | `32 Lloyd(2.00mm)` | 53% |
| 192 | `32 OD MS 9.400` | A2 | 100 | 57 | `32 Lloyd(2.00mm)` | 53% |
| 193 | `32 OD PIPE MS` | B2 | 25 | 5 | `32OD 2mm ms pipe` | 62% |
| 194 | `32 ROUND 2MM` | B1 | 100 | 81 | `12 Round CRC` | 67% |
| 195 | `32 ROUND PIPE` | B1 | 40 | 10 | `12 Round CRC` | 64% |
| 196 | `32X32X 11.200 MS` | A4 | 35 | 35 | `25x25x1.20 MS` | 76% |
| 197 | `32X32X 12.400 MS` | A4 | 25 | 17 | `25x25x2.00 MS` | 76% |
| 198 | `32X32X1.4 GP` | A2 | 50 | 47 | `25x25x1.2mm GP` | 69% |
| 199 | `32X32X1.6 GP` | A3, A6 | 210 | 84 | `250x25x1.6 GI` | 72% |
| 200 | `32X32X1.6 GP OLD` | A4 | 60 | 43 | `250x25x1.6 GI` | 62% |
| 201 | `32X32X2 MS` | A3 | 90 | 19 | `132x132x4.00MS` | 67% |
| 202 | `32X32X3 18FT` | D2 GROUND | 50 | 0 | `12x3 Flat` | 57% |
| 203 | `35X20X 6.200` | A4 | 20 | 3 | `35x20(6.200) Egg Pipe` | 61% |
| 204 | `35X35X4 ANGLE` | D3 GROUND | 0 | 0 | `35X35X4mm L` | 75% |
| 205 | `35X35X5 ANGLE` | D2 GROUND | 100 | 0 | `35X35X5mm L` | 75% |
| 206 | `35X35X5X GI ANGLE` | AMUL NEW RACK | 100 | 61 | `35X35X5mm L` | 64% |
| 207 | `35X5 FLAT` | D2 GROUND | 100 | 0 | `25x5 Flat` | 89% |
| 208 | `38 OD MS 6.600` | A3 | 63 | 2 | `38OD 2mm ms pipe` | 53% |
| 209 | `38 OD MS 9.600` | A3 | 113 | 80 | `38OD 2mm ms pipe` | 53% |
| 210 | `38x38x1.6 MM` | B1 | 125 | 83 | `38x38x1.60MS` | 83% |
| 211 | `38X38X3 MS JSW` | D3 GROUND | 0 | 40 | `38x38x3mm MS` | 77% |
| 212 | `38X38X6.800` | A4 | 20 | 17 | `38x38x1.80GI` | 78% |
| 213 | `40 GI C-CLASS` | A4 | 25 | 9 | `GI c class` | 78% |
| 214 | `40 GI ROUND B-CLASS` | A4 | 30 | 14 | `GI Bclass` | 64% |
| 215 | `40 GI ROUND PIPE 2MM` | B3 | 100 | 80 | `EG Round X Square Adaptor white 200mm` | 53% |
| 216 | `40 OD PIPE 1.6` | B2 | 90 | 72 | `20OD 2mm ms pipe` | 53% |
| 217 | `40 OD PIPE 1.8` | B2 | 25 | 10 | `20OD 2mm ms pipe` | 53% |
| 218 | `40X20X1.6 Door Chanal` | A2 | 80 | 53 | `40x20x1.60GI` | 55% |
| 219 | `40X20X1.8 TATA` | B1 | 44 | 44 | `40x20x1.80GI` | 69% |
| 220 | `40x20x2 MS KD` | A2 | 80 | 31 | `20x20x2mm MS` | 72% |
| 221 | `40X20X2 TATA` | B2 | 6 | 6 | `40x10 Flat` | 64% |
| 222 | `40X40X1.6 GP` | B2 | 40 | 28 | `40x20x1.60GI` | 75% |
| 223 | `40X40X1.6 MS` | A1, A2 | 195 | 156 | `40x20x1.60MS` | 83% |
| 224 | `40X40X1.8 GP OLD` | A4 | 60 | 33 | `40x20x1.20mm GP` | 65% |
| 225 | `40X40X2 GP TATA` | A6 | 30 | 14 | `40x40x2mm MS` | 59% |
| 226 | `40X40X2.5 TATA` | B2 | 1 | 1 | `40X40X5mm L` | 64% |
| 227 | `40X40X2.6 MS` | A1 | 50 | 43 | `40x40x2mm MS` | 83% |
| 228 | `40X40X20 FT C ANGLE` | D2 GROUND | 70 | 0 | `40X40X4mm L` | 53% |
| 229 | `40X40X3 18 FT ANGLE` | D3 GROUND | 0 | 0 | `40X40X4mm L` | 53% |
| 230 | `40X40X3 18FT ANGLE` | D3 GROUND | 0 | 0 | `40X40X4mm L` | 55% |
| 231 | `40X40X5 ANGLE` | D3 GROUND | 0 | 0 | `40X40X5mm L` | 75% |
| 232 | `40X40X5X GI ANGLE` | AMUL NEW RACK | 80 | 59 | `40X40X5mm L` | 64% |
| 233 | `40X5X GI FLAT MIX` | AMUL NEW RACK | 100 | 30 | `40x5 Flat` | 69% |
| 234 | `40X5X18FT GI FLAT` | AMUL NEW RACK | 100 | 28 | `40x5 Flat` | 69% |
| 235 | `40X5X20FT GI FLAT` | AMUL NEW RACK | 100 | 24 | `40x5 Flat` | 69% |
| 236 | `48 OD MS 10.600` | A2, A3 | 101 | 23 | `48OD 2mm ms pipe` | 52% |
| 237 | `48 OD MS 12.200` | A3 | 53 | 53 | `38OD 2mm ms pipe (12.2 kg)` | 54% |
| 238 | `48 OD MS 5.200` | A3 | 63 | 63 | `48OD 2mm ms pipe` | 53% |
| 239 | `48 OD MS ROUND` | E2 GROUND OFFICE SIDE | 90 | 68 | `8mm Round Bar` | 59% |
| 240 | `48 OD PIPE 2MM` | B2 | 68 | 14 | `48OD 2mm ms pipe` | 60% |
| 241 | `50 GI B-CLASS` | A4 | 30 | 25 | `GI Bclass` | 82% |
| 242 | `50 GI C-CLASS` | A4 | 10 | 9 | `GI c class` | 78% |
| 243 | `50 GI ROUND 1.6` | B5 | 32 | 32 | `25 Round CRC` | 59% |
| 244 | `50 GI ROUND PIPE 1.6 MM` | B3 | 60 | 32 | `15mm Gi 1.6mmA` | 54% |
| 245 | `50 ROUND PIPE` | B1 | 60 | 58 | `25 Round CRC` | 64% |
| 246 | `50 Round Pipe 2mm` | B1, B2 | 60 | 54 | `EG End Cap white 200mm` | 56% |
| 247 | `50X25X1.4 MS` | A4 | 200 | 8 | `50x25x1.60MS` | 83% |
| 248 | `50X25X2 TATA` | B2 | 90 | 75 | `50x5 Flat` | 67% |
| 249 | `50X25X2.5 TATA` | B2 | 4 | 4 | `50x25x2.50MS` | 69% |
| 250 | `50X25X2.6 MS` | A1 | 60 | 36 | `50x25x1.60MS` | 83% |
| 251 | `50X40 I.BIM` | A4 | 25 | 25 | `50x50x1.40GI` | 52% |
| 252 | `50X5 GI FLAT` | AMUL NEW RACK | 220 | 60 | `50x5 Flat` | 86% |
| 253 | `50X50X 1.4 MS` | A4 | 20 | 10 | `50x50x1.60MS` | 80% |
| 254 | `50X50X1.8 TATA` | B1 | 10 | 10 | `50x50x1.80GI` | 69% |
| 255 | `50X50X2 GP TATA` | AMUL 4TH ROW | 50 | 120 | `50x50x1.2mm GP` | 69% |
| 256 | `50X50X2.6 GP` | A1 | 50 | 34 | `50x50x1.2mm GP` | 77% |
| 257 | `50X50X2.6 MS` | A1 | 49 | 49 | `50x50x1.60MS` | 83% |
| 258 | `50X50X20FT C ANGLE` | D2 GROUND | 100 | 0 | `50x50x2.00GI` | 60% |
| 259 | `50X50X5X ANGLE GI` | AMUL NEW RACK | 20 | 48 | `50X50X5mm L` | 64% |
| 260 | `6.4FT UPVC GREY` | AG-9 | 50 | 23 | `6.4ft Bamboo UPVC grey (Grey  upvc bamboo)` | 53% |
| 261 | `6.4FT UPVC RED` | AG-9 | 50 | 24 | `6.4ft Bamboo UPVC Red (Red UPVC Sheets bamboo)` | 47% |
| 262 | `60 OD MS 12.600` | A3 | 42 | 42 | `20 Lloyd(2.00mm)` | 52% |
| 263 | `60 OD MS 17.600` | A2 | 84 | 60 | `60OD 2mm ms pipe` | 52% |
| 264 | `60 OD PIPE 1.6 MS` | B2 | 68 | 68 | `60OD 1.6mm ms pipe (14 kg)` | 56% |
| 265 | `60 OD PIPE MS` | B2 | 50 | 36 | `60OD 2mm ms pipe` | 62% |
| 266 | `60X10X1.4 MS` | A1 | 43 | 13 | `60x10x1.4mm GP` | 77% |
| 267 | `60X40X2 GP TATA` | AMUL 4TH ROW | 133 | 120 | `60x40x2.00GI` | 59% |
| 268 | `60X40X2 TATA` | B2 | 95 | 60 | `60x40x2.00GI` | 58% |
| 269 | `60X40X2.6 GP` | A6 | 107 | 79 | `60x40x1.60GI` | 75% |
| 270 | `60X40X2.6 MS` | A1 | 40 | 20 | `60x40x1.60MS` | 83% |
| 271 | `60X40X3 TATA` | B2 | 2 | 2 | `40x3 Flat` | 67% |
| 272 | `60X60X2 GP` | A3, B4 | 210 | 36 | `50x50x1.2mm GP` | 67% |
| 273 | `65 C CLASS` | B2 | 15 | 11 | `GI c class` | 80% |
| 274 | `65 GI B-CLASS` | A4 | 20 | 8 | `GI Bclass` | 82% |
| 275 | `65 GI ROUND 2MM` | AMUL 3RD ROW | 55 | 52 | `25 Round CRC` | 59% |
| 276 | `65X16X FLAT` | A2 | 30 | 15 | `65X6 Flat` | 90% |
| 277 | `65X65X6 GI ANGLE` | AMUL NEW RACK | 50 | 29 | `65X65X6mm L` | 67% |
| 278 | `66X33X2 TATA` | B2 | 15 | 15 | `12x3 Flat` | 48% |
| 279 | `6FT JSW SHEET` | C4 | 100 | 74 | `3mtr JSW Ridge` | 52% |
| 280 | `6FT TATA RED` | C4 | 150 | 100 | `TATA Grey Ridge` | 59% |
| 281 | `6FT UPVC BROWN` | AG-9 | 50 | 31 | `6ft Clear Polycarbonate` | 49% |
| 282 | `6X10FTX8MM WOODEN PLANK` | AMUL GROUND | 0 | 386 | `6" x10ft 8mm wooden textured plank` | 77% |
| 283 | `70X35X 18FT C CHANAL` | A6 | 80 | 37 | `5ft Clear Polycarbonate` | 47% |
| 284 | `70X35X 20FT FLAT` | A5 | 0 | 0 | `75x10 Flat` | 69% |
| 285 | `70X70X5 L ANGLE` | A3 | 50 | 8 | `10x75  Fastners` | 60% |
| 286 | `70X70X6 MS` | AMUL 3RD ROW | 3000 | 17 | `20x20x1.6mm MS` | 67% |
| 287 | `72X72X1.6 GP` | B2 | 30 | 8 | `72x72x1.60MS` | 75% |
| 288 | `72X72X1.8 GP` | B2, E2 GROUND OFFICE SIDE | 68 | 8 | `72x72x2.00 GI` | 72% |
| 289 | `72X72X2 GP TATA` | AMUL 4TH ROW | 75 | 75 | `72x72x2.00 GI` | 64% |
| 290 | `72X72X2 JSW` | B2 | 40 | 16 | `72x72x2.00MS` | 70% |
| 291 | `72X72X2.6 GP` | E2 GROUND OFFICE SIDE, AMUL 3RD ROW | 103 | 49 | `72x72x2.00 GI` | 80% |
| 292 | `75X25X2.6 GP` | A1 | 40 | 35 | `275x25x1.6 GI` | 80% |
| 293 | `75X40X 18FT H` | A5 | 0 | 0 | `C Channel 75x40 (18ft H)` | 65% |
| 294 | `75X40X 18FT L` | A5 | 0 | 0 | `C Channel 75x40 (18ft L)` | 65% |
| 295 | `75X40X 20 FT C CHANAL L` | D2 GROUND | 50 | 0 | `1 x 1 x 2mm 4ft GI MESH` | 43% |
| 296 | `75X40X 20FT C CHANAL H` | D2 GROUND | 50 | 0 | `4ft Clear Polycarbonate` | 44% |
| 297 | `75X40X 21FT GI CHANAL` | A6 | 80 | 3 | `1 x 1 x 2mm 4ft GI MESH` | 50% |
| 298 | `75X75X2 GP` | A6, B1, B2, B3, E2 GROUND OFFICE SIDE | 221 | 92 | `75x75x2 .00Gi` | 78% |
| 299 | `75X75X2.3 TATA` | B2 | 0 | 1 | `75x75x2 .00Gi` | 59% |
| 300 | `80 C CLASS` | B2 | 13 | 13 | `GI c class` | 80% |
| 301 | `80 GI B CLASS` | AMUL 3RD ROW | 3000 | 11 | `GI Bclass` | 82% |
| 302 | `80 GI ROUND PIPE 2MM` | B3 | 33 | 33 | `EG Round X Square Adaptor white 200mm` | 53% |
| 303 | `80 ROUND PIPE 2MM` | B1 | 30 | 9 | `EG End Cap white 200mm` | 56% |
| 304 | `80X40X 2 TATA` | B2 | 12 | 12 | `80x40x2.00GI` | 56% |
| 305 | `80X40X1.6 GI TATA` | A4 | 25 | 5 | `80x40x1.60GI` | 76% |
| 306 | `80X40X1.8 TATA` | B1 | 14 | 14 | `80x40x1.80GI` | 69% |
| 307 | `80X40X2 GP TATA` | A4 | 30 | 23 | `80x40x2.00GI` | 59% |
| 308 | `80X40X2 TATA` | B2 | 17 | 17 | `80x40x2.00GI` | 58% |
| 309 | `80X40X2 TATA GP` | A4 | 25 | 19 | `80x40x2.00GI` | 59% |
| 310 | `80X40X2.6 GP` | B2, D3 GROUND, AMUL 4TH ROW | 114 | 94 | `80x40x1.60GI` | 75% |
| 311 | `8FT GEOROOF 0.45 RED` | C4, G7 OUT SIDE | 454 | 388 | `8ft georoof (georoof 0.35mm red)` | 73% |
| 312 | `8FT GEOROOF 0.47 RED` | AMUL GROUND | 100 | 115 | `8ft Georoof Red Ridges` | 71% |
| 313 | `8FT GEOROOF LINER  GREY 0.35` | AMUL GROUND | 150 | 56 | `8ft georoof liner seet grey (georoof 0.35mm liner grey)` | 67% |
| 314 | `8FT GEOROOF LINER  WHITE 0.35` | C4 | 100 | 32 | `8ft georoof liner seet white (georoof 0.35mm liner white)` | 67% |
| 315 | `8FT JSW SHEET 0.45` | G7 OUT SIDE | 150 | 104 | `8ft JSW(0.45)C+ (jsw c+ 0.45mm)` | 57% |
| 316 | `8FT TATA` | D1 GROUND | 0 | 22 | `18x4 Flat` | 47% |
| 317 | `8FT TATA BLUE 0.47` | C4 | 100 | 43 | `TATA Blue Ridge` | 61% |
| 318 | `8FT TATA GREEN 0.47` | AMUL GROUND | 100 | 45 | `TATA Green Ridge` | 63% |
| 319 | `8FT TATA RED 0.47` | G7 OUT SIDE | 150 | 115 | `8ft TATA Red(0.47) (TATA RED 0.47mm)` | 64% |
| 320 | `8FT TATA TILES RED 0.47` | D1 GROUND | 50 | 22 | `8ft TATA TILE (TATA TILE red)` | 65% |
| 321 | `8FT UPVC BROWN` | AG-9 | 70 | 27 | `4ft 1mm roll` | 46% |
| 322 | `8FT UPVC GREY` | AG-9 | 70 | 47 | `8ft Georoof Grey Ridges` | 50% |
| 323 | `8FT UPVC RED` | AG-9 | 70 | 50 | `Bamboo UPVC Profile Ridges` | 47% |
| 324 | `8X4X5 PLANE SHEET MS` | D6 GROUND | 0 | 8 | `8x4x5mm  PLATE chequered` | 64% |
| 325 | `8X4X6 CHQ PLAT MS` | D6 GROUND | 0 | 8 | `8x4x6mm MS` | 59% |
| 326 | `8X4X6 PLANE SHEET MS` | D6 GROUND | 0 | 3 | `8x4x6mm  PLATE chequered` | 64% |
| 327 | `8X4X8 PLANE SHEET MS` | D6 GROUND | 0 | 2 | `8X4X2mm PLATE chequered` | 60% |
| 328 | `90X90X4 MS` | A5 | 0 | 2 | `60x60x4mm ms` | 73% |
| 329 | `95X25X 1.4 GP` | A1 | 23 | 23 | `75x25x1.40 GI` | 77% |
| 330 | `95x25x1.4 GP` | A1 | 60 | 41 | `75x25x1.40 GI` | 80% |
| 331 | `CUT PCS 7.40MTR` | E3 MULTIROW | 0 | 1 | `15 C Class(5.00mm)` | 42% |
| 332 | `D PIPE MS` | B1 | 95 | 45 | `20OD 2mm ms pipe` | 48% |
| 333 | `D PIPE MS 1.6` | B5 | 60 | 50 | `25OD 1.6mm ms pipe (6.6 kg)` | 45% |
| 334 | `ECO PRO 8X10 B PLANK` | AMUL NEW RACK | 0 | 0 | `Ecopro Cement Wood Plank  8x4x8mm` | 53% |
| 335 | `GATE CHANAL 21FT` | D2 GROUND | 500 | 0 | `C Channel 70x35 (18ft)` | 53% |
| 336 | `HEAD S` | A3 | 120 | 102 | `16 Polished Bar` | 38% |
| 337 | `HEAD SECTION U TYPE` | A4 | 30 | 11 | `EG Square Tee (Junction) white` | 49% |
| 338 | `I BIM 250X100X20FT` | D6 GROUND | 0 | 2 | `8inch I Beam 200x100 20ft` | 70% |
| 339 | `MULTIWALL ROLL 10MM 4FT WHITE` | E3 MULTIROW | 0 | 2 | `Multiwall Rolls 10mm 4ft` | 87% |
| 340 | `MULTIWALL ROLL 4FT BLUE` | E3 MULTIROW | 0 | 1 | `Multiwall Rolls 6mm 4ft` | 78% |
| 341 | `MULTIWALL ROLL 4FT BROWN` | E3 MULTIROW | 0 | 1 | `Multiwall Rolls 6mm 4ft` | 77% |
| 342 | `MULTIWALL ROLL 4FT GRAY` | E3 MULTIROW | 0 | 2 | `Multiwall Rolls 6mm 4ft` | 78% |
| 343 | `MULTIWALL ROLL 4FT WHITE` | E3 MULTIROW | 0 | 4 | `Multiwall Rolls 6mm 4ft` | 77% |
| 344 | `T ANGLE 2 MS 18FT` | AMUL NEW RACK | 42 | 42 | `C Channel 70x35 (18ft)` | 51% |
| 345 | `T ANGLE 2 MS 20FT` | AMUL NEW RACK | 42 | 11 | `C Channel 125x65 (20ft)` | 55% |
| 346 | `TATA TILES 10FT` | D3 GROUND | 0 | 30 | `8ft TATA TILE (TATA TILE red)` | 50% |
| 347 | `TATA TILES 12FT` | D3 GROUND | 0 | 30 | `8ft TATA TILE (TATA TILE red)` | 50% |
| 348 | `V RIDGE BROWN` | AG-9 | 80 | 52 | `TATA Red Ridge 3mtr` | 50% |
| 349 | `V RIDGE GREY` | AG-9 | 80 | 39 | `TATA Red Ridge 3mtr` | 52% |
| 350 | `V RIDGE RED` | AG-9 | 80 | 52 | `TATA Red Ridge 3mtr` | 53% |
