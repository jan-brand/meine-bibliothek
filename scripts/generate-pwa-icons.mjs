import {writeFileSync,mkdirSync} from 'node:fs';
import {deflateSync} from 'node:zlib';
// Deterministic opaque PNG icons, no third-party renderer required.
function crc32(buf){let c=0xffffffff;for(const b of buf){c^=b;for(let i=0;i<8;i++)c=(c>>>1)^((c&1)?0xedb88320:0);}return (c^0xffffffff)>>>0;}
function chunk(type,data){const t=Buffer.from(type),len=Buffer.alloc(4),crc=Buffer.alloc(4);len.writeUInt32BE(data.length);crc.writeUInt32BE(crc32(Buffer.concat([t,data])));return Buffer.concat([len,t,data,crc]);}
const lines=[];
const line=(a,b)=>lines.push([a,b]);
const curve=(a,b,c)=>{let prev=a;for(let i=1;i<=32;i++){const t=i/32,u=1-t;const p=[u*u*a[0]+2*u*t*b[0]+t*t*c[0],u*u*a[1]+2*u*t*b[1]+t*t*c[1]];line(prev,p);prev=p;}};
curve([256,155],[177,98],[92,141]);line([92,141],[92,355]);curve([92,355],[177,312],[256,369]);curve([256,369],[335,312],[420,355]);line([420,355],[420,141]);curve([420,141],[335,98],[256,155]);line([256,155],[256,369]);
curve([124,185],[177,163],[222,193]);curve([124,229],[177,207],[222,237]);curve([290,193],[335,163],[388,185]);curve([290,237],[335,207],[388,229]);
function dist(x,y,a,b){const dx=b[0]-a[0],dy=b[1]-a[1];const t=Math.max(0,Math.min(1,((x-a[0])*dx+(y-a[1])*dy)/(dx*dx+dy*dy||1)));return Math.hypot(x-a[0]-t*dx,y-a[1]-t*dy);}
function icon(size,maskable){const scale=maskable?.72:1;const stride=1+size*3;const raw=Buffer.alloc(stride*size);for(let y=0;y<size;y++)for(let x=0;x<size;x++){let hit=0;for(const oy of [.25,.75])for(const ox of [.25,.75]){const xx=((x+ox)*512/size-256)/scale+256,yy=((y+oy)*512/size-256)/scale+256;if(lines.some(([a,b])=>dist(xx,yy,a,b)<=8))hit++;}const p=y*stride+1+x*3;for(let c=0;c<3;c++)raw[p+c]=Math.round([36,62,53][c]+([213,187,135][c]-[36,62,53][c])*hit/4);}const h=Buffer.alloc(13);h.writeUInt32BE(size,0);h.writeUInt32BE(size,4);h[8]=8;h[9]=2;return Buffer.concat([Buffer.from([137,80,78,71,13,10,26,10]),chunk('IHDR',h),chunk('IDAT',deflateSync(raw)),chunk('IEND',Buffer.alloc(0))]);}
mkdirSync('public',{recursive:true});
for(const [name,size,maskable] of [['icon-192.png',192,false],['icon-512.png',512,false],['icon-maskable.png',512,true],['apple-touch-icon.png',180,false]])writeFileSync('public/'+name,icon(size,maskable));
