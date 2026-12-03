(() => {
    const soundButton = document.querySelector("[data-duck-sound]");
    const audioStatus = document.querySelector("[data-audio-status]");

    if (soundButton) {
        const duckSound = new Audio("assets/audio/duck-quack.mp3?v=2");
        duckSound.preload = "auto";

        if (!duckSound.canPlayType("audio/mpeg")) {
            soundButton.disabled = true;
            soundButton.title = soundButton.dataset.unsupportedMessage;
            if (audioStatus) audioStatus.textContent = soundButton.dataset.unsupportedMessage;
        } else {
            soundButton.addEventListener("click", async () => {
                try {
                    duckSound.currentTime = 0;
                    await duckSound.play();
                    if (audioStatus) audioStatus.textContent = "";
                } catch (error) {
                    console.error("Could not play the duck sound.", error);
                    if (audioStatus) audioStatus.textContent = soundButton.dataset.errorMessage;
                }
            });
        }
    }

    const ducklingsButton = document.querySelector("[data-ducklings]");
    if (ducklingsButton) {
        ducklingsButton.addEventListener("click", () => {
            const layer = document.createElement("div");
            const reducedMotion = window.matchMedia
                && window.matchMedia("(prefers-reduced-motion: reduce)").matches;
            const duckCount = reducedMotion ? 4 : 8;

            layer.className = "duck-flight-layer";
            layer.setAttribute("aria-hidden", "true");

            for (let index = 0; index < duckCount; index += 1) {
                const duck = document.createElement("img");
                const duration = reducedMotion ? 650 : 2400 + Math.random() * 800;

                duck.className = "duck-flyer";
                duck.src = "assets/gifs/buck.gif";
                duck.alt = "";
                duck.draggable = false;
                duck.style.top = `${10 + Math.random() * 75}%`;
                duck.style.setProperty("--flight-duration", `${Math.round(duration)}ms`);
                duck.style.setProperty("--flight-delay", `${Math.round(Math.random() * (reducedMotion ? 100 : 450))}ms`);
                if (reducedMotion) duck.style.left = `${Math.random() * 85}%`;
                layer.append(duck);
            }

            document.body.append(layer);
            window.setTimeout(() => layer.remove(), reducedMotion ? 1000 : 3800);
        });
    }
})();
