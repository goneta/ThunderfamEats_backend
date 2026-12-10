window.relativeTime = {
  props: {
    datetime: {
      type: String,
      required: true,
    },
    label: {
      type: String,
      default: "Requested",
    },
  },
  data() {
    return {
      formattedTime: "",
      timer: null,
    };
  },
  mounted() {
    this.updateTime();
    // Update every 10 seconds to keep it reactive
    this.timer = setInterval(this.updateTime, 10000);
  },
  beforeDestroy() {
    clearInterval(this.timer);
  },
  methods: {
    updateTime() {
      if (!this.datetime) {
        this.formattedTime = "";
        return;
      }

      const now = moment();
      const target = moment(this.datetime);
      const diffInSeconds = now.diff(target, "seconds");

      const prefix = this.label ? `${this.label} ` : "";
      
      if (diffInSeconds < 60) {
        this.formattedTime = `${prefix}just now`;
      } else {
        this.formattedTime = `${prefix}${target.fromNow(true)} ago`;
      }
    },
  },
  template: "<span>{{ formattedTime }}</span>",
};
