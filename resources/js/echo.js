import Echo from "laravel-echo";
import Pusher from "pusher-js";

window.Pusher = Pusher;

const echo = new Echo({
    broadcaster: "pusher",
    key: "b314d4f3393bc52b66b5",
    secret: "5fa9800b0831bb40bacf",
    app_id: "1848821",
    cluster: "mt1",
    forceTLS: true,
    // encrypted: true,
});

export default echo;
