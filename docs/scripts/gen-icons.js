const fs = require('fs');
const path = require('path');

const iconsDir = path.join(__dirname, '../static/icons');

if (!fs.existsSync(iconsDir)) {
  fs.mkdirSync(iconsDir, { recursive: true });
}

const createPng = (color) => {
  const size = 48;
  const png = Buffer.alloc(67 + size * size * 4);
  png.writeUInt32BE(0x89504E47, 0);
  png.writeUInt32BE(0x0D0A1A0A, 4);
  
  const ihdr = Buffer.alloc(13);
  ihdr.writeUInt32BE(size, 0);
  ihdr.writeUInt32BE(size, 4);
  ihdr[8] = 8;
  ihdr[9] = 6;
  ihdr[10] = 0;
  ihdr[11] = 0;
  ihdr[12] = 0;
  
  const ihdrChunk = createChunk('IHDR', ihdr);
  ihdrChunk.copy(png, 8);
  
  const rawData = [];
  for (let y = 0; y < size; y++) {
    rawData.push(0);
    for (let x = 0; x < size; x++) {
      const cx = size / 2;
      const cy = size / 2;
      const dist = Math.sqrt((x - cx) ** 2 + (y - cy) ** 2);
      const alpha = dist < size / 3 ? 255 : 0;
      rawData.push(color.r, color.g, color.b, alpha);
    }
  }
  
  const zlib = require('zlib');
  const compressed = zlib.deflateSync(Buffer.from(rawData));
  const idatChunk = createChunk('IDAT', compressed);
  idatChunk.copy(png, 8 + ihdrChunk.length);
  
  const iendChunk = createChunk('IEND', Buffer.alloc(0));
  iendChunk.copy(png, 8 + ihdrChunk.length + idatChunk.length);
  
  return png.slice(0, 8 + ihdrChunk.length + idatChunk.length + iendChunk.length);
};

function createChunk(type, data) {
  const length = Buffer.alloc(4);
  length.writeUInt32BE(data.length, 0);
  
  const typeBuffer = Buffer.from(type);
  const crcData = Buffer.concat([typeBuffer, data]);
  const crc = crc32(crcData);
  const crcBuffer = Buffer.alloc(4);
  crcBuffer.writeUInt32BE(crc >>> 0, 0);
  
  return Buffer.concat([length, typeBuffer, data, crcBuffer]);
}

function crc32(data) {
  let crc = 0xFFFFFFFF;
  const table = [];
  for (let i = 0; i < 256; i++) {
    let c = i;
    for (let j = 0; j < 8; j++) {
      c = (c & 1) ? (0xEDB88320 ^ (c >>> 1)) : (c >>> 1);
    }
    table[i] = c;
  }
  for (let i = 0; i < data.length; i++) {
    crc = table[(crc ^ data[i]) & 0xFF] ^ (crc >>> 8);
  }
  return crc ^ 0xFFFFFFFF;
}

const icons = {
  'home': { r: 107, g: 122, b: 114 },
  'home-active': { r: 93, g: 201, b: 148 },
  'category': { r: 107, g: 122, b: 114 },
  'category-active': { r: 93, g: 201, b: 148 },
  'user': { r: 107, g: 122, b: 114 },
  'user-active': { r: 93, g: 201, b: 148 },
};

Object.entries(icons).forEach(([name, color]) => {
  const png = createPng(color);
  fs.writeFileSync(path.join(iconsDir, `${name}.png`), png);
  console.log(`Created ${name}.png`);
});

console.log('All icons generated successfully!');
