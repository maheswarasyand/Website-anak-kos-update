// Lightweight, local 3D projection for devices without WebGL. No network/assets needed.
// Orthographic camera + depth-buffered shaded cuboid faces, drawn in Canvas 2D.
export function mountSoftwareKos(el, rooms) {
    const canvas = document.createElement('canvas');
    canvas.tabIndex = 0;
    canvas.setAttribute('aria-label', 'Model kos 3D ringan. Geser untuk memutar, pilih kamar dari daftar.');
    canvas.style.cssText = 'width:100%;height:100%;display:block;touch-action:none;cursor:grab';
    const ctx = canvas.getContext('2d', {willReadFrequently: true});
    if (!ctx) throw new Error('Canvas 2D tidak tersedia');
    el.replaceChildren(canvas);
    el.dataset.renderer = 'software';
    let mode = 'overview', active = null, angle = .38, elevation = .42, zoom = 1, pointer = null, regions = [];
    let w=0,h=0, scale=1, center=[0,0,0];
    const clamp=(n,a,b)=>Math.min(b,Math.max(a,n));
    const color=(hex,f)=>{const n=parseInt(hex.slice(1),16);return `rgb(${clamp(Math.round((n>>16)*f),0,255)},${clamp(Math.round(((n>>8)&255)*f),0,255)},${clamp(Math.round((n&255)*f),0,255)})`;};
    const emit=()=>{el.dataset.mode=mode;el.dataset.roomId=active||'';el.dataset.hoverId='';window.dispatchEvent(new CustomEvent('kos-state',{detail:{mode,roomId:active,renderer:'software'}}));};
    const projection=([x,y,z])=>{x-=center[0];y-=center[1];z-=center[2];const a=x*Math.cos(angle)-z*Math.sin(angle), b=x*Math.sin(angle)+z*Math.cos(angle);return [w/2+a*scale,h*.52-(y*Math.cos(elevation)-b*Math.sin(elevation))*scale,y*Math.sin(elevation)+b*Math.cos(elevation)];};
    function draw(){
        const cw=el.clientWidth,ch=el.clientHeight;if(!cw||!ch)return;
        // Keep software rasterization bounded even on large or high-DPI screens.
        const ratio=Math.min(1,Math.sqrt(600000/(cw*ch)));w=Math.max(1,Math.round(cw*ratio));h=Math.max(1,Math.round(ch*ratio));
        if(canvas.width!==w||canvas.height!==h){canvas.width=w;canvas.height=h;}
        const gradient=ctx.createLinearGradient(0,0,0,h);gradient.addColorStop(0,'#f5faff');gradient.addColorStop(1,'#c9e0f4');ctx.fillStyle=gradient;ctx.fillRect(0,0,w,h);
        ctx.strokeStyle='#9bbbd428';ctx.lineWidth=1;
        for(let x=0;x<w;x+=32){ctx.beginPath();ctx.moveTo(x,0);ctx.lineTo(x,h);ctx.stroke();}
        for(let y=0;y<h;y+=32){ctx.beginPath();ctx.moveTo(0,y);ctx.lineTo(w,y);ctx.stroke();}
        const faces=[],labels=[];regions=[];
        const floors=[...new Set(rooms.map(r=>Number(r.floor)||1))].sort((a,b)=>a-b), slots=[...new Set(rooms.map(r=>Number(r.slot)||0))].sort((a,b)=>a-b);
        const nx=slots.length||1,ny=floors.length||1,span=nx*4.45;
        center=mode==='overview'?[span/2,ny*3.3/2,2.4]:[2.2,1.0,2.5];
        scale=(mode==='overview'?Math.min(w/(span+6),h/(ny*3.3+7.4)):Math.min(w/8.2,h/7.2))*zoom;
        function box(x,y,z,a,b,c,hex,room=null){
            const p=[[x,y,z],[x+a,y,z],[x+a,y+b,z],[x,y+b,z],[x,y,z+c],[x+a,y,z+c],[x+a,y+b,z+c],[x,y+b,z+c]].map(projection);
            [[0,3,2,1,.75],[4,5,6,7,.96],[0,4,7,3,.82],[1,2,6,5,.88],[3,7,6,2,1.08],[0,1,5,4,.65]].forEach(([i,j,k,l,f])=>{const ps=[p[i],p[j],p[k],p[l]];const cross=(ps[1][0]-ps[0][0])*(ps[2][1]-ps[0][1])-(ps[1][1]-ps[0][1])*(ps[2][0]-ps[0][0]);if(cross<0)faces.push({ps,fill:color(hex,f)});});
        }
        function furnish(r,x,y,z,overview){
            const has=k=>(r.facilities||[]).includes(k);const blue=r.status==='terisi'?'#8799ac':'#246dc0';
            box(x,y-.16,z,4.4,.16,5,'#dfc7a6',r.id);
            box(x,y,z,4.4,2.85,.13,'#eff5fc',r.id);
            // Cutaway side walls leave the furnishings visible from the front.
            box(x,y,z,.13,overview?1.25:1.05,5,'#cadfe5',r.id);
            box(x+4.27,y,z,.13,overview?.72:.48,5,'#d1e2f0',r.id);
            for(let a=.45;a<4.4;a+=.45)box(x+a,y+.001,z+.15,.014,.005,4.7,'#bba58b');
            box(x+.15,y+.015,z+.16,4.1,.07,.07,'#ffffff');
            if(has('jendela')){box(x+.52,y+1.45,z+.14,1.5,.98,.05,'#53758e');box(x+.58,y+1.51,z+.20,1.38,.86,.02,'#a9dbe6');box(x+1.25,y+1.51,z+.23,.05,.86,.02,'#ffffff');}
            if(has('kasur')){box(x+.32,y,z+.34,1.65,.32,2.28,'#967956');box(x+.34,y+.32,z+.36,1.61,.20,2.24,'#f7f6ee');box(x+.33,y+.52,z+1.15,1.63,.065,1.46,blue);box(x+.48,y+.52,z+.47,1.32,.15,.44,'#ffffff');box(x+.28,y,z+.22,1.72,.86,.12,'#ac8f69');box(x+.46,y+.587,z+2.05,1.38,.045,.26,'#aad7eb');}
            if(has('lemari')){box(x+3.06,y,z+.19,1.04,2.05,.64,'#bca785');box(x+3.52,y+.65,z+.85,.045,.4,.03,'#344c60');box(x+3.57,y+.08,z+.84,.018,1.88,.028,'#a68b67');box(x+3.65,y+.65,z+.85,.045,.4,.03,'#344c60');}
            if(has('meja')){box(x+3.05,y+.76,z+1.40,1.04,.10,1.55,'#bc9b71');for(const dx of [3.08,3.95])for(const dz of [1.44,2.84])box(x+dx,y,z+dz,.09,.76,.09,'#837057');box(x+2.48,y+.45,z+1.95,.48,.1,.5,'#234d68');box(x+2.41,y+.55,z+1.95,.07,.48,.5,'#234d68');box(x+2.66,y,z+2.15,.12,.45,.12,'#536b76');box(x+3.25,y+.86,z+1.92,.51,.04,.45,'#4b657a');box(x+3.64,y+.9,z+1.92,.04,.34,.45,'#253e56');}
            if(has('ac')){box(x+2.28,y+2.38,z+.18,1.2,.28,.23,'#fafafa');box(x+2.35,y+2.40,z+.42,1.06,.06,.02,'#a2b9c4');}
            if(has('kamar_mandi_dalam')){box(x+.16,y,z+3.2,.10,2.05,1.12,'#8dc8c3');}
            box(x+1.57,y+.008,z+2.8,1.18,.025,1.15,'#c3ddec');
            for(let j=0;j<5;j++)box(x+1.63+j*.22,y+.034,z+2.87,.028,.006,1,'#e8f4fb');
            if(!overview){box(x+2.55,y+1.48,z+.16,.62,.74,.045,'#c7e5f6');box(x+2.63,y+1.56,z+.21,.46,.58,.025,'#497fbe');}
            
            if(overview){box(x,y+2.66,z+4.87,4.4,.24,.13,r.match===false?'#8295aa':r.status==='tersedia'?'#175ba7':'#60768c',r.id);labels.push({p:projection([x+2.2,y+2.88,z+5.09]),text:r.name,id:r.id});}
        }
        if(mode==='overview'){
            box(-1.05,-.52,-.85,span+2.1,.18,7.4,'#7398be');
            box(-.85,-.34,-.65,span+1.7,.20,7.0,'#e8f1f9');
            box(-.68,-.13,5.45,span+1.35,.07,.72,'#b9d7ee');
            for(let i=0;i<ny;i++){const y=i*3.3;box(-.15,y-.25,-.12,span+.3,.21,6.22,'#f7faff');box(-.18,y-.06,6.11,span+.36,.12,.12,'#3275b6');box(-.15,y+.03,6.0,span+.3,.10,.08,'#205272');for(let x=0;x<=span;x+=1.1)box(x,y,6,.06,.92,.06,'#678fa2');box(-.15,y+.9,6,span+.3,.07,.08,'#205272');}
            rooms.forEach(r=>furnish(r,slots.indexOf(Number(r.slot)||0)*4.45,floors.indexOf(Number(r.floor)||1)*3.3,0,true));
            box(-.3,ny*3.3-.24,-.22,span+.6,.18,.52,'#3275b6');
            for(const xx of [-.35,span+.22])box(xx,-.12,-.2,.16,ny*3.3,.16,'#70a1cf');
        }else{
            const r=rooms.find(r=>r.id===active)||rooms[0];if(r){box(-.22,-.33,-.22,4.84,.16,5.44,'#7e9fbf');furnish(r,0,0,0,false);}
        }
        // Depth buffer: unlike painter sorting, long walls/floors cannot paint over nearer furniture.
        const image=ctx.getImageData(0,0,w,h), pixels=image.data, depth=new Float32Array(w*h);depth.fill(-Infinity);
        const edge=(a,b,x,y)=>(x-a[0])*(b[1]-a[1])-(y-a[1])*(b[0]-a[0]);
        function triangle(a,b,c,rgb){
            const area=edge(a,b,c[0],c[1]);if(Math.abs(area)<.0001)return;
            const x0=Math.max(0,Math.floor(Math.min(a[0],b[0],c[0]))),x1=Math.min(w-1,Math.ceil(Math.max(a[0],b[0],c[0])));
            const y0=Math.max(0,Math.floor(Math.min(a[1],b[1],c[1]))),y1=Math.min(h-1,Math.ceil(Math.max(a[1],b[1],c[1])));
            for(let y=y0;y<=y1;y++)for(let x=x0;x<=x1;x++){
                const u=edge(b,c,x+.5,y+.5)/area,v=edge(c,a,x+.5,y+.5)/area,t=1-u-v;
                if(u<-.00001||v<-.00001||t<-.00001)continue;
                const z=u*a[2]+v*b[2]+t*c[2],index=y*w+x;
                if(z<depth[index])continue;depth[index]=z;const i=index*4;pixels[i]=rgb[0];pixels[i+1]=rgb[1];pixels[i+2]=rgb[2];pixels[i+3]=255;
            }
        }
        for(const f of faces){const rgb=f.fill.match(/\d+/g).map(Number);triangle(f.ps[0],f.ps[1],f.ps[2],rgb);triangle(f.ps[0],f.ps[2],f.ps[3],rgb);}
        if(el.hasAttribute('data-poster')) for(let i=0;i<depth.length;i++) if(depth[i]===-Infinity) pixels[i*4+3]=0;
        ctx.putImageData(image,0,0);
        for(const l of labels){const [x,y]=l.p;ctx.font='600 11px system-ui';const text=l.text.length>18?l.text.slice(0,17)+'…':l.text;const tw=ctx.measureText(text).width+14;ctx.fillStyle='#174675';ctx.beginPath();ctx.roundRect(x-tw/2,y-12,tw,19,6);ctx.fill();ctx.fillStyle='#fff';ctx.textAlign='center';ctx.fillText(text,x,y+1);regions.push({x,y,id:l.id});}
    }
    function go(id){if(!rooms.some(r=>r.id===id))return;active=id;mode='dollhouse';angle=.53;elevation=.60;zoom=1;draw();emit();}
    function reset(){mode='overview';active=null;angle=.38;elevation=.42;zoom=1;draw();emit();}
    const goto=e=>go(e.detail?.id), onZoom=e=>{const factor=Number(e.detail?.factor);if(!Number.isFinite(factor)||factor<=0)return;zoom=clamp(zoom/factor,.65,1.8);draw();};
    const down=e=>{canvas.focus({preventScroll:true});pointer={x:e.clientX,y:e.clientY,sx:e.clientX,sy:e.clientY};canvas.setPointerCapture?.(e.pointerId);canvas.style.cursor='grabbing';};
    let scheduledDraw=0;
    const requestDraw=()=>{if(!scheduledDraw)scheduledDraw=requestAnimationFrame(()=>{scheduledDraw=0;draw();});};
    const move=e=>{if(!pointer)return;angle=clamp(angle+(e.clientX-pointer.x)*.008,-1.15,1.15);elevation=clamp(elevation+(e.clientY-pointer.y)*.005,.18,1.05);pointer.x=e.clientX;pointer.y=e.clientY;requestDraw();};
    const up=e=>{if(pointer&&mode==='overview'&&Math.hypot(e.clientX-pointer.sx,e.clientY-pointer.sy)<6){const rect=canvas.getBoundingClientRect();const hit=regions.find(r=>Math.hypot(r.x-(e.clientX-rect.left)*w/rect.width,r.y-(e.clientY-rect.top)*h/rect.height)<24);if(hit)go(hit.id);}pointer=null;canvas.style.cursor='grab';};
    const key=e=>{if(!['ArrowLeft','ArrowRight','ArrowUp','ArrowDown','+','-'].includes(e.key))return;e.preventDefault();if(e.key==='ArrowLeft')angle=clamp(angle-.13,-1.15,1.15);if(e.key==='ArrowRight')angle=clamp(angle+.13,-1.15,1.15);if(e.key==='ArrowUp')elevation=clamp(elevation+.1,.18,1.05);if(e.key==='ArrowDown')elevation=clamp(elevation-.1,.18,1.05);if(e.key==='+')zoom=clamp(zoom*1.15,.65,1.8);if(e.key==='-')zoom=clamp(zoom/1.15,.65,1.8);draw();};
    const listeners=[[canvas,'pointerdown',down],[canvas,'pointermove',move],[canvas,'pointerup',up],[canvas,'pointercancel',()=>{pointer=null;canvas.style.cursor='grab';}],[canvas,'keydown',key],[window,'kos-goto',goto],[window,'kos-reset',reset],[window,'kos-exit',reset],[window,'kos-zoom',onZoom]];
    listeners.forEach(([target,event,fn])=>target.addEventListener(event,fn));const observer=new ResizeObserver(draw);observer.observe(el);draw();emit();
    return {dispose(){if(scheduledDraw)cancelAnimationFrame(scheduledDraw);observer.disconnect();listeners.forEach(([target,event,fn])=>target.removeEventListener(event,fn));canvas.remove();}};
}
