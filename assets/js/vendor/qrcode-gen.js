/* Minimal ISO/IEC 18004 QR Code SVG Generator (MIT License)
 * Byte mode, ECC Level M, Versions 1..10 (up to 213 UTF-8 bytes).
 * Exposes window.AAMET_QR = { matrix(text), svg(text, opts) }.
 */
(function (root) {
  'use strict';

  // GF(256) with primitive polynomial 0x11D
  var EXP = new Uint8Array(512);
  var LOG = new Uint8Array(256);
  (function () {
    var x = 1;
    for (var i = 0; i < 255; i++) {
      EXP[i] = x;
      LOG[x] = i;
      x <<= 1;
      if (x & 0x100) x ^= 0x11D;
    }
    for (var j = 255; j < 512; j++) EXP[j] = EXP[j - 255];
  })();

  function gfMul(a, b) {
    return (a === 0 || b === 0) ? 0 : EXP[LOG[a] + LOG[b]];
  }

  function rsGenerator(deg) {
    var poly = [1];
    for (var i = 0; i < deg; i++) {
      var next = new Array(poly.length + 1).fill(0);
      var r = EXP[i];
      for (var j = 0; j < poly.length; j++) {
        next[j] ^= poly[j];
        next[j + 1] ^= gfMul(poly[j], r);
      }
      poly = next;
    }
    return poly;
  }

  function rsEncode(data, ecLen) {
    var gen = rsGenerator(ecLen);
    var res = new Uint8Array(ecLen);
    for (var i = 0; i < data.length; i++) {
      var factor = data[i] ^ res[0];
      res.copyWithin(0, 1);
      res[ecLen - 1] = 0;
      for (var j = 0; j < ecLen; j++) {
        res[j] ^= gfMul(gen[j + 1], factor);
      }
    }
    return res;
  }

  // Version table for ECC Level M: [totalDataCodewords, ecPerBlock, g1Blocks, g1Data, g2Blocks, g2Data, alignCenters]
  var VER_M = [
    null,
    [16,  10, 1, 16, 0,  0, []],           // V1 (21x21)
    [28,  16, 1, 28, 0,  0, [6, 18]],      // V2 (25x25)
    [44,  26, 1, 44, 0,  0, [6, 22]],      // V3 (29x29)
    [64,  18, 2, 32, 0,  0, [6, 26]],      // V4 (33x33)
    [86,  24, 2, 43, 0,  0, [6, 30]],      // V5 (37x37)
    [108, 16, 4, 27, 0,  0, [6, 34]],      // V6 (41x41)
    [124, 18, 4, 31, 0,  0, [6, 22, 38]],  // V7 (45x45)
    [154, 22, 2, 38, 2, 39, [6, 24, 42]],  // V8 (49x49)
    [182, 22, 3, 36, 2, 37, [6, 26, 46]],  // V9 (53x53)
    [216, 26, 4, 43, 1, 44, [6, 28, 50]],  // V10 (57x57)
  ];

  // BCH(15,5) format info for ECC M (00) and masks 0..7, XOR 0x5412
  var FMT_M = [0x5412, 0x5125, 0x5E7C, 0x5B4B, 0x45F9, 0x40CE, 0x4F97, 0x4AA0];

  // Version info (BCH 18,6) for versions 7..10
  var VER_INFO = {
    7: 0x07C94,
    8: 0x085BC,
    9: 0x09A99,
    10: 0x0A4D3
  };

  function utf8Bytes(str) {
    if (typeof TextEncoder !== 'undefined') {
      return Array.from(new TextEncoder().encode(str));
    }
    var out = [];
    for (var i = 0; i < str.length; i++) {
      var c = str.charCodeAt(i);
      if (c < 0x80) out.push(c);
      else if (c < 0x800) out.push(0xC0 | (c >> 6), 0x80 | (c & 0x3F));
      else out.push(0xE0 | (c >> 12), 0x80 | ((c >> 6) & 0x3F), 0x80 | (c & 0x3F));
    }
    return out;
  }

  function selectVersion(byteLen) {
    for (var v = 1; v < VER_M.length; v++) {
      var countBits = v <= 9 ? 8 : 16;
      var capacity = Math.floor((VER_M[v][0] * 8 - 4 - countBits) / 8);
      if (byteLen <= capacity) return v;
    }
    return VER_M.length - 1;
  }

  function buildCodewords(bytes, v) {
    var spec = VER_M[v];
    var totalData = spec[0];
    var countBits = v <= 9 ? 8 : 16;

    var bits = [];
    function pushBits(val, len) {
      for (var i = len - 1; i >= 0; i--) bits.push((val >> i) & 1);
    }

    pushBits(0x4, 4); // Byte mode
    pushBits(bytes.length, countBits);
    for (var i = 0; i < bytes.length; i++) pushBits(bytes[i], 8);

    var maxBits = totalData * 8;
    var term = Math.min(4, maxBits - bits.length);
    for (var t = 0; t < term; t++) bits.push(0);
    while (bits.length % 8 !== 0) bits.push(0);

    var data = new Uint8Array(totalData);
    for (var b = 0; b < bits.length; b += 8) {
      var byte = 0;
      for (var k = 0; k < 8; k++) byte = (byte << 1) | bits[b + k];
      data[b >> 3] = byte;
    }
    var padIdx = bits.length >> 3;
    var pads = [0xEC, 0x11];
    for (var p = 0; padIdx + p < totalData; p++) data[padIdx + p] = pads[p & 1];

    // Split into blocks & compute EC
    var ecLen = spec[1];
    var g1 = spec[2], g1Len = spec[3], g2 = spec[4], g2Len = spec[5];
    var dataBlocks = [], ecBlocks = [], off = 0;
    for (var i1 = 0; i1 < g1; i1++) {
      var blk1 = data.subarray(off, off + g1Len);
      off += g1Len;
      dataBlocks.push(blk1);
      ecBlocks.push(rsEncode(blk1, ecLen));
    }
    for (var i2 = 0; i2 < g2; i2++) {
      var blk2 = data.subarray(off, off + g2Len);
      off += g2Len;
      dataBlocks.push(blk2);
      ecBlocks.push(rsEncode(blk2, ecLen));
    }

    var out = [];
    var maxData = Math.max(g1Len, g2Len);
    for (var col = 0; col < maxData; col++) {
      for (var bi = 0; bi < dataBlocks.length; bi++) {
        if (col < dataBlocks[bi].length) out.push(dataBlocks[bi][col]);
      }
    }
    for (var ec = 0; ec < ecLen; ec++) {
      for (var ej = 0; ej < ecBlocks.length; ej++) out.push(ecBlocks[ej][ec]);
    }
    return out;
  }

  function makeGrid(size) {
    var g = new Array(size);
    for (var r = 0; r < size; r++) g[r] = new Int8Array(size).fill(-1);
    return g;
  }

  function placeFinder(grid, r0, c0) {
    var size = grid.length;
    for (var dr = -1; dr <= 7; dr++) {
      for (var dc = -1; dc <= 7; dc++) {
        var r = r0 + dr, c = c0 + dc;
        if (r < 0 || c < 0 || r >= size || c >= size) continue;
        var inOuter = dr >= 0 && dr <= 6 && dc >= 0 && dc <= 6;
        var val = 0;
        if (inOuter) {
          val = (dr === 0 || dr === 6 || dc === 0 || dc === 6 || (dr >= 2 && dr <= 4 && dc >= 2 && dc <= 4)) ? 1 : 0;
        }
        grid[r][c] = val;
      }
    }
  }

  function placeAlignment(grid, r0, c0) {
    for (var dr = -2; dr <= 2; dr++) {
      for (var dc = -2; dc <= 2; dc++) {
        var dist = Math.max(Math.abs(dr), Math.abs(dc));
        grid[r0 + dr][c0 + dc] = (dist === 2 || dist === 0) ? 1 : 0;
      }
    }
  }

  function buildBase(v) {
    var size = v * 4 + 17;
    var grid = makeGrid(size);
    var isFunc = makeGrid(size);

    placeFinder(grid, 0, 0);
    placeFinder(grid, 0, size - 7);
    placeFinder(grid, size - 7, 0);

    // Timing patterns
    for (var i = 8; i < size - 8; i++) {
      var tv = (i % 2 === 0) ? 1 : 0;
      if (grid[6][i] === -1) grid[6][i] = tv;
      if (grid[i][6] === -1) grid[i][6] = tv;
    }

    // Alignment patterns (skip only those overlapping the 3 finder corners)
    var centers = VER_M[v][6];
    for (var ai = 0; ai < centers.length; ai++) {
      for (var aj = 0; aj < centers.length; aj++) {
        var cr = centers[ai], cc = centers[aj];
        if ((cr < 9 && cc < 9) || (cr < 9 && cc >= size - 9) || (cr >= size - 9 && cc < 9)) continue;
        placeAlignment(grid, cr, cc);
      }
    }

    // Dark module
    grid[size - 8][8] = 1;

    // Reserve format info
    for (var f = 0; f < 9; f++) {
      if (grid[8][f] === -1) grid[8][f] = 0;
      if (grid[f][8] === -1) grid[f][8] = 0;
    }
    for (var f2 = 0; f2 < 8; f2++) {
      if (grid[8][size - 1 - f2] === -1) grid[8][size - 1 - f2] = 0;
      if (grid[size - 1 - f2][8] === -1) grid[size - 1 - f2][8] = 0;
    }

    // Version info for v >= 7
    if (v >= 7 && VER_INFO[v]) {
      var vi = VER_INFO[v];
      for (var b = 0; b < 18; b++) {
        var bit = (vi >> b) & 1;
        var a = Math.floor(b / 3), c = (b % 3) + size - 11;
        grid[a][c] = bit;
        grid[c][a] = bit;
      }
    }

    for (var rr = 0; rr < size; rr++) {
      for (var cc2 = 0; cc2 < size; cc2++) {
        isFunc[rr][cc2] = grid[rr][cc2] !== -1 ? 1 : 0;
      }
    }
    return { size: size, grid: grid, isFunc: isFunc };
  }

  function applyFormat(grid, mask) {
    var size = grid.length;
    var fmt = FMT_M[mask];
    // Copy 1: top-left (ISO/IEC 18004 Section 7.9, MSB=14 at (8,0) .. LSB=0 at (0,8))
    var coords1 = [
      [8, 0], [8, 1], [8, 2], [8, 3], [8, 4], [8, 5], [8, 7], [8, 8],
      [7, 8], [5, 8], [4, 8], [3, 8], [2, 8], [1, 8], [0, 8]
    ];
    for (var i = 0; i < 15; i++) {
      var bit = (fmt >> (14 - i)) & 1;
      grid[coords1[i][0]][coords1[i][1]] = bit;
    }
    // Copy 2: bottom-left vertical (bits 14..8) + top-right horizontal (bits 7..0)
    for (var j = 0; j < 7; j++) {
      grid[size - 1 - j][8] = (fmt >> (14 - j)) & 1;
    }
    for (var k = 0; k < 8; k++) {
      grid[8][size - 8 + k] = (fmt >> (7 - k)) & 1;
    }
    grid[size - 8][8] = 1;
  }

  function maskBit(mask, r, c) {
    switch (mask) {
      case 0: return ((r + c) % 2) === 0;
      case 1: return (r % 2) === 0;
      case 2: return (c % 3) === 0;
      case 3: return ((r + c) % 3) === 0;
      case 4: return ((Math.floor(r / 2) + Math.floor(c / 3)) % 2) === 0;
      case 5: return ((r * c) % 2 + (r * c) % 3) === 0;
      case 6: return (((r * c) % 2 + (r * c) % 3) % 2) === 0;
      case 7: return (((r + c) % 2 + (r * c) % 3) % 2) === 0;
    }
    return false;
  }

  function placeData(base, codewords, mask) {
    var size = base.size;
    var grid = base.grid.map(function (row) { return new Int8Array(row); });
    var bitIdx = 0;
    var totalBits = codewords.length * 8;
    var up = true;

    for (var col = size - 1; col >= 1; col -= 2) {
      if (col === 6) col--;
      for (var i = 0; i < size; i++) {
        var r = up ? (size - 1 - i) : i;
        for (var dx = 0; dx < 2; dx++) {
          var c = col - dx;
          if (base.isFunc[r][c]) continue;
          var bit = 0;
          if (bitIdx < totalBits) {
            bit = (codewords[bitIdx >> 3] >> (7 - (bitIdx & 7))) & 1;
            bitIdx++;
          }
          if (maskBit(mask, r, c)) bit ^= 1;
          grid[r][c] = bit;
        }
      }
      up = !up;
    }
    applyFormat(grid, mask);
    return grid;
  }

  function penalty(grid) {
    var size = grid.length;
    var score = 0;
    // Run lengths
    for (var r = 0; r < size; r++) {
      var run = 1;
      for (var c = 1; c < size; c++) {
        if (grid[r][c] === grid[r][c - 1]) {
          run++;
          if (run === 5) score += 3;
          else if (run > 5) score += 1;
        } else run = 1;
      }
    }
    for (var c2 = 0; c2 < size; c2++) {
      var run2 = 1;
      for (var r2 = 1; r2 < size; r2++) {
        if (grid[r2][c2] === grid[r2 - 1][c2]) {
          run2++;
          if (run2 === 5) score += 3;
          else if (run2 > 5) score += 1;
        } else run2 = 1;
      }
    }
    // 2x2 blocks
    for (var br = 0; br < size - 1; br++) {
      for (var bc = 0; bc < size - 1; bc++) {
        var v = grid[br][bc];
        if (v === grid[br][bc + 1] && v === grid[br + 1][bc] && v === grid[br + 1][bc + 1]) score += 3;
      }
    }
    // Dark ratio
    var dark = 0;
    for (var dr = 0; dr < size; dr++) {
      for (var dc = 0; dc < size; dc++) dark += grid[dr][dc];
    }
    var k = Math.floor(Math.abs(dark * 20 / (size * size) - 10));
    score += k * 10;
    return score;
  }

  function matrix(text) {
    var bytes = utf8Bytes(String(text || ''));
    var v = selectVersion(bytes.length);
    var codewords = buildCodewords(bytes, v);
    var base = buildBase(v);
    var bestGrid = null;
    var bestScore = Infinity;
    for (var m = 0; m < 8; m++) {
      var g = placeData(base, codewords, m);
      var sc = penalty(g);
      if (sc < bestScore) {
        bestScore = sc;
        bestGrid = g;
      }
    }
    return bestGrid;
  }

  function svg(text, opts) {
    opts = opts || {};
    var margin = typeof opts.margin === 'number' ? opts.margin : 2;
    var fg = opts.fg || '#14265C';
    var bg = opts.bg || '#FFFFFF';
    var grid = matrix(text);
    var n = grid.length;
    var dim = n + margin * 2;
    var d = '';
    for (var r = 0; r < n; r++) {
      for (var c = 0; c < n; c++) {
        if (grid[r][c]) {
          d += 'M' + (c + margin) + ',' + (r + margin) + 'h1v1h-1z';
        }
      }
    }
    return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' + dim + ' ' + dim + '" shape-rendering="crispEdges" role="img" aria-label="UPI QR code">'
      + '<rect width="' + dim + '" height="' + dim + '" fill="' + bg + '"/>'
      + '<path d="' + d + '" fill="' + fg + '"/>'
      + '</svg>';
  }

  root.AAMET_QR = { matrix: matrix, svg: svg };
})(typeof window !== 'undefined' ? window : globalThis);
