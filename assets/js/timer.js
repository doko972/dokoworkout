/* ==========================================================================
   DokoWorkout - Compte à rebours
   Le temps restant est calculé à partir de l'heure de fin, pas en comptant
   les "tics" : il reste juste même si le téléphone met l'onglet en pause.
   ========================================================================== */

// onTick(restant, total) est appelée régulièrement, onEnd() à la fin.
// Renvoie de quoi ajouter du temps, passer ou arrêter le compte à rebours.
export function startCountdown(seconds, onTick, onEnd) {
  let endAt = Date.now() + seconds * 1000;
  let total = seconds;

  const stop = () => clearInterval(interval);

  const tick = () => {
    const remaining = Math.max(0, Math.ceil((endAt - Date.now()) / 1000));
    onTick(remaining, total);
    if (remaining === 0) {
      stop();
      onEnd();
    }
  };

  // 4 vérifications par seconde : l'affichage change pile à la bonne seconde
  const interval = setInterval(tick, 250);
  tick();

  return {
    addSeconds(extra) {
      endAt += extra * 1000;
      total += extra;
      tick();
    },
    skip() {
      stop();
      onEnd();
    },
    stop,
  };
}
