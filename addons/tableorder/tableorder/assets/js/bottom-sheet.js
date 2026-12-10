window.bottomSheet = {
  props: {
    bg_color: {
      type: String,
      default: "bg-ink-50",
    },
    isOpen: {
      type: Boolean,
      required: true,
    },
    title: {
      type: String,
      default: "",
    },
    hasBody: {
      type: Boolean,
      default: true,
      required: false,
    },
  },
  template: `
    <Transition name="sheet-slide">
      <div v-if="isOpen" class="fixed inset-0 z-[70]">
        <!-- Backdrop -->
        <div 
          class="fade fixed inset-0 bg-ink-950/50 modal-backdrop transition-opacity duration-300"
          :style="{ opacity: backdropOpacity }"
          @click="close"
        ></div>

        <!-- Sheet Container -->
        <div 
          ref="sheet"
          class="sheet fixed z-[70] left-0 right-0 bottom-0 mx-auto rounded-t-3xl shadow-pop px-5 pt-3 pb-6 max-w-[480px] touch-none"
         :class="[
            bg_color,
            { 
              'dragging-sheet': dragging,
              'transition-transform duration-300 ease-out': !dragging 
            }
          ]"
          :style="{ transform: sheetTransform }"
          @pointerdown="onPointerDown"
          @pointermove="onPointerMove"
          @pointerup="onPointerEnd"
          @pointercancel="onPointerEnd"
        >
          <!-- Handle -->
          <div class="sheet-handle w-10 h-1.5 rounded-full bg-ink-200 mx-auto mb-4 cursor-grab active:cursor-grabbing"></div>
          
          <!-- Header -->
          <h3 v-if="title" class="font-display text-[18px] font-semibold mb-3">{{ title }}</h3>
          
          <!-- Dynamic Content Slot -->        
          <div v-if="hasBody" class="sheet-body overflow-y-auto max-h-[70vh]">
            <slot></slot>
          </div>
          <template v-else>
             <slot></slot>
          </template>
        </div>
      </div>
    </Transition>
  `,
  data() {
    return {
      dragging: false,
      startY: 0,
      dragY: 0,
      sheetHeight: 0,
    };
  },
  computed: {
    sheetTransform() {
      return this.dragY > 0 ? `translateY(${this.dragY}px)` : "";
    },
    backdropOpacity() {
      if (!this.dragging || !this.sheetHeight) return "";
      return String(Math.max(0, 1 - this.dragY / (this.sheetHeight * 0.7)));
    },
  },
  watch: {
    isOpen(val) {
      // Prevent body scrolling when opened
      document.body.style.overflow = val ? "hidden" : "";
    },
  },
  beforeDestroy() {
    document.body.style.overflow = "";
  },
  methods: {
    close() {
      this.$emit("close");
    },
    onPointerDown(e) {
      if (!e.target.closest(".sheet-handle")) return;
      this.dragging = true;
      this.dragY = 0;
      this.startY = e.clientY;

      const sheetEl = this.$refs.sheet;
      this.sheetHeight = sheetEl ? sheetEl.offsetHeight : 400;

      try {
        e.target.setPointerCapture(e.pointerId);
      } catch (err) {}
    },
    onPointerMove(e) {
      if (!this.dragging) return;
      this.dragY = Math.max(0, e.clientY - this.startY);
    },
    onPointerEnd() {
      if (!this.dragging) return;
      this.dragging = false;

      if (this.dragY > this.sheetHeight * 0.28) {
        this.close();
      }

      this.dragY = 0;
    },
  },
};
