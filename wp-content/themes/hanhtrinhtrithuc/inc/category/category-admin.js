(() => {
 const root = document.querySelector('#htt-builder');
 if (!root) return;
 const {types, defaults, children, config} = JSON.parse(root.dataset.settings);
 function el(parent, tag, text = '', attrs = {}) {
   const node = document.createElement(tag);
   node.textContent = text;
   Object.assign(node, attrs);
   parent.append(node);
   return node;
 }
 const hidden = el(root, 'input', '', {type:'hidden', name:'htt_layout'});
 function save() { hidden.value = JSON.stringify(config); }
 function button(parent, label, onclick) {
   return el(parent,'button',label,{type:'button',className:'button',onclick});
 }
 function field(parent, row, key, label, choices) {
   const wrap = el(parent,'label',label+' ');
   const input = el(wrap,choices?'select':'input');
   if (choices) {
     Object.entries(choices).forEach(([value,text])=>el(input,'option',text,{value}));
   } else {
     input.type = {boolean:'checkbox',number:'number'}[typeof row[key]] || 'text';
   }
   const check = input.type === 'checkbox';
   if (check) input.checked = row[key];
   else input.value = row[key];
   input.oninput = () => {
     row[key] = check ? input.checked : input.type==='number' ? Number(input.value) : input.value;
     save();
   };
   return input;
 }
 const mode = field(root,config,'mode','Kiểu trang',{default:'Mặc định', custom:'Tùy chỉnh',inherit:'Kế thừa chuyên mục cha'});
 const panel = el(root,'div');
 const note = el(root,'p','Khi kế thừa, dữ liệu vẫn lấy từ chuyên mục đang xem. Nếu không có bố cục cha, trang dùng mẫu mặc định.');
 const list = el(panel,'div');
 const add = el(panel,'select','',{'ariaLabel':'Loại mục'});
 Object.entries(types).forEach(([value,text])=>el(add,'option',text,{value}));
 button(panel,'Thêm mục',()=>{config.sections.push({...defaults.find(r=>r.type===add.value)}); draw();});
 button(panel,'Khôi phục mẫu',()=>{if(confirm('Thay thế các mục hiện tại bằng mẫu ban đầu?')){config.sections=defaults.map(r=>({...r}));draw();}});
 function draw() {
   save();
   panel.hidden = config.mode !== 'custom';
   note.hidden = config.mode !== 'inherit';
   list.replaceChildren();
   config.sections.forEach((row,i)=>{
     const box = el(list,'details','',{id:'htt-row-'+i});
     const summary = el(box,'summary');
     el(summary,'span','⠿',{className:'handle',title:'Kéo để sắp xếp'});
     field(summary,row,'enabled','Hiện');
     el(summary,'strong',row.title || types[row.type]);
     const body = el(box,'div','',{className:'fields'});
     const f = (...args)=>field(body,row,...args);
     f('title','Tiêu đề').addEventListener('input',()=>summary.querySelector('strong').textContent=row.title||types[row.type]);
     f('subtitle','Mô tả ngắn');
     const has = (...keys)=>keys.includes(row.type);
     if (has('hero')) f('background','URL ảnh nền');
     if (has('newsletter')) f('form','Mã ngắn biểu mẫu đã đăng ký');
     if (!has('hero','newsletter')) {
       f('limit','Số lượng (1–60)');
       f('hideEmpty','Ẩn khi trống');
     }
     if (!has('hero','newsletter','quotes')) {
       f('category','Nguồn',{0:'Chuyên mục hiện tại',...children});
       f('children','Gồm chuyên mục con');
     }
     if (has('posts','books','authors','comments')) {
       const options = {grid:'Lưới',list:'Danh sách',slider:'Cuộn ngang'};
       if (has('authors')) options.marquee='Chạy ngang';
       f('layout','Kiểu',options);
       f('columns','Cột máy tính (1–6)');
       f('mobile','Cột điện thoại (1–2)');
     }
     if (has('posts')) {
       f('ids','ID bài chọn tay, cách nhau bằng dấu phẩy');
       f('order','Thứ tự',{new:'Mới nhất',old:'Cũ nhất',title:'Tên bài'});
       for(const [key,title] of Object.entries({image:'Ảnh',date:'Ngày đăng',reading:'Thời gian đọc',excerpt:'Mô tả',more:'Xem thêm'})) f(key,title);
     }
     if (has('books')) f('filters','Bộ lọc thể loại');
     if (has('authors')) f('rows','Số hàng chạy (1–3)');
     if (has('comments')) f('mode','Bình luận',{mixed:'Ưu tiên nổi bật',latest:'Mới nhất',featured:'Chỉ nổi bật'});
     if (has('quotes')) {
       f('interval','Thời gian chuyển (2–60 giây)');
       f('fallback','Dùng câu nói trang chủ nếu trống');
     }
     const actions = el(box,'div');
     const move = to=>{config.sections.splice(to,0,...config.sections.splice(i,1));draw();};
     button(actions,'Lên',()=>move(i-1)).disabled=!i;
     button(actions,'Xuống',()=>move(i+1)).disabled=i===config.sections.length-1;
     button(actions,'Nhân bản',()=>{config.sections.splice(i+1,0,{...row});draw();});
     button(actions,'Xóa',()=>{config.sections.splice(i,1);draw();});
   });
 }
 mode.onchange=draw;
 jQuery(list).sortable({handle:'.handle',update(){
   config.sections=Array.from(list.children,node=>config.sections[Number(node.id.split('-').pop())]);
   draw();
 }});
 draw();
})();
