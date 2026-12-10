// window.TableHeader = Vue.createApp({
//   data() {
//     return {};
//   },

//   mounted() {
//     lucide.createIcons();
//   },

//   updated() {
//     lucide.createIcons();
//   },
// }).mount("#top-header");

function closeLangSheet() {
  hideSheet("langSheet", "langBackdrop");
}

function showSheet(sheetId, backdropId) {
  document.getElementById(backdropId).classList.remove("fade-hidden");
  document.getElementById(sheetId).classList.remove("sheet-hidden");
  document.body.style.overflow = "hidden";
}

function hideSheet(sheetId, backdropId) {
  document.getElementById(backdropId).classList.add("fade-hidden");
  document.getElementById(sheetId).classList.add("sheet-hidden");
  document.body.style.overflow = "";
}

function makeSheetDraggable(sheetId, backdropId, closeFn) {
  const sheet = document.getElementById(sheetId);
  const backdrop = backdropId ? document.getElementById(backdropId) : null;
  if (!sheet) return;
  let dragging = false,
    startY = 0,
    dragY = 0,
    sheetHeight = 0;

  sheet.addEventListener("pointerdown", (e) => {
    if (!e.target.closest(".sheet-handle")) return;
    dragging = true;
    dragY = 0;
    startY = e.clientY;
    sheetHeight = sheet.offsetHeight || 400;
    sheet.classList.add("dragging-sheet");
    try {
      sheet.setPointerCapture(e.pointerId);
    } catch (err) {}
  });

  sheet.addEventListener("pointermove", (e) => {
    if (!dragging) return;
    dragY = Math.max(0, e.clientY - startY); // only follow downward drags
    sheet.style.transform = `translateY(${dragY}px)`;
    if (backdrop)
      backdrop.style.opacity = String(
        Math.max(0, 1 - dragY / (sheetHeight * 0.7)),
      );
  });

  function endDrag() {
    if (!dragging) return;
    dragging = false;
    sheet.classList.remove("dragging-sheet");
    sheet.style.transform = "";
    if (backdrop) backdrop.style.opacity = "";
    if (dragY > sheetHeight * 0.28) {
      closeFn();
    }
    dragY = 0;
  }
  sheet.addEventListener("pointerup", endDrag);
  sheet.addEventListener("pointercancel", endDrag);
}

makeSheetDraggable("langSheet", "langBackdrop", closeLangSheet);
