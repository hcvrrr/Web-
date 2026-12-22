
const TEL=document.body.dataset.tel,NOMBRE=document.body.dataset.nombre,cart={};
const wa=t=>"https://wa.me/"+TEL+"?text="+encodeURIComponent(t);
document.querySelectorAll("[data-wa]").forEach(a=>a.href=wa(a.dataset.wa));
function draw(){
 const box=document.getElementById("items");box.textContent="";
 const ids=Object.keys(cart);
 if(!ids.length)box.textContent="Aún no agregas productos. También puedes escribir tu idea abajo.";
 ids.forEach(id=>{const r=document.createElement("div");r.className="item";
  const s=document.createElement("label");s.textContent=cart[id].n;s.htmlFor="q"+id;
  const q=document.createElement("input");q.type="number";q.min=0;q.id="q"+id;q.value=cart[id].q;
  q.onchange=()=>{const v=parseInt(q.value,10);if(v>0)cart[id].q=v;else delete cart[id];draw()};
  r.append(s,q);box.append(r)});
 link();
}
function link(){
 const l=Object.values(cart).map(c=>"- "+c.q+" x "+c.n),d=document.getElementById("det").value.trim();
 document.getElementById("send").href=wa(["Hola "+NOMBRE+", quiero hacer un pedido.",...l,d&&"Detalles: "+d].filter(Boolean).join("\n"));
}
document.querySelectorAll(".card").forEach(c=>{const id=c.dataset.id,b=c.querySelector(".add");
 b.onclick=()=>{cart[id]=cart[id]||{n:c.querySelector("h3").textContent,q:0};cart[id].q++;draw();b.textContent="Agregado ("+cart[id].q+")"}});
document.getElementById("det").oninput=link;draw();
const calm=matchMedia("(prefers-reduced-motion: reduce)").matches;
addEventListener("scroll",()=>{const m=document.documentElement.scrollHeight-innerHeight;document.getElementById("bar").style.transform="scaleX("+(m>0?scrollY/m:0)+")"},{passive:true});
if(!calm&&"IntersectionObserver" in window){const io=new IntersectionObserver(es=>es.forEach(e=>{if(!e.isIntersecting)return;io.unobserve(e.target);
 e.target.animate([{opacity:0,transform:"translateY(50px)"},{opacity:1,transform:"none"}],{duration:700,easing:"ease-out"})}),{threshold:.15});
 document.querySelectorAll("h2,.card,.split>*,.box").forEach(el=>{if(el.getBoundingClientRect().top>innerHeight)io.observe(el)})}
const big=document.getElementById("big");
document.querySelectorAll(".zoom").forEach(b=>b.onclick=()=>{const i=b.querySelector("img"),o=big.querySelector("img");o.src=i.src;o.alt=i.alt;big.showModal()});
big.onclick=()=>big.close();
(()=>{const g=document.getElementById("gal");if(!g)return;
const n=g.children.length,caben=matchMedia("(max-width:700px)").matches?1:3;
if(n<=caben){g.parentElement.nextElementSibling.classList.add("hide");return}
if(n<caben+2){[...g.children].forEach(f=>{const c=f.cloneNode(true);c.querySelector(".zoom").onclick=f.querySelector(".zoom").onclick;g.append(c)})}
const gal=document.getElementById("gal"),prev=document.getElementById("prev"),next=document.getElementById("next"),pausa=document.getElementById("pos");
const paso=()=>gal.children[1].offsetLeft-gal.children[0].offsetLeft;
let parado=calm,encima=false,espera;
// siempre queda una foto escondida antes de la primera visible, así el giro no tiene fin
function centrar(){const k=Math.round(gal.scrollLeft/paso())-1;
 for(let i=0;i<k;i++)gal.append(gal.firstElementChild);
 for(let i=0;i>k;i--)gal.prepend(gal.lastElementChild);
 gal.scrollLeft=paso()}
let reloj;
const andar=()=>{clearInterval(reloj);reloj=setInterval(()=>{if(!parado&&!encima&&!big.open&&!document.hidden)mover(1)},3000)};
const mover=d=>{andar();gal.scrollBy({left:d*paso(),behavior:calm?"auto":"smooth"})};
gal.addEventListener("scroll",()=>{clearTimeout(espera);espera=setTimeout(centrar,150)},{passive:true});
prev.onclick=()=>mover(-1);next.onclick=()=>mover(1);
gal.onkeydown=e=>{if(e.key==="ArrowRight")mover(1);if(e.key==="ArrowLeft")mover(-1)};
const zona=gal.parentElement;
zona.onpointerenter=e=>{if(e.pointerType==="mouse")encima=true};zona.onpointerleave=()=>encima=false;
gal.ontouchstart=()=>encima=true;gal.ontouchend=()=>setTimeout(()=>encima=false,2500);
const rotulo=()=>pausa.textContent=parado?"▶ Rotar":"❚❚ Pausar";
pausa.onclick=()=>{parado=!parado;rotulo()};rotulo();
andar();
gal.prepend(gal.lastElementChild);gal.scrollLeft=paso();addEventListener("resize",()=>gal.scrollLeft=paso());

})();
