S = "https://conference.stlukes-clc.com"
LOGO = S + "/wp-content/uploads/2015/10/cropped-lge_conf_logo1.png"

def head(title, note):
    return f"""<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>{title}</title>
<link rel="stylesheet" href="style.css">
</head>
<body>
<div class="mock-note">{note}</div>
<header class="site-header">
  <div class="wrap masthead">
    <img src="{LOGO}" alt="" width="64" height="64">
    <a class="brand" href="index.html">
      <span class="brand-name">Concordia Lutheran Conference</span>
      <span class="brand-sub">Orthodox in doctrine and practice</span>
    </a>
    <div class="masthead-aside">
      <strong>3rd Sunday in Advent</strong>
      Sunday, December 13
      <form class="search" role="search" onsubmit="return false"><input type="search" placeholder="Search the site" aria-label="Search"><button>Search</button></form>
    </div>
  </div>
  <nav class="nav" aria-label="Main"><ul class="wrap">
    <li><a href="#" aria-current="page">Home</a></li>
    <li><a href="{S}/category/devotions/">Devotions</a></li>
    <li><a href="{S}/doctrine-and-documents/">Beliefs</a></li>
    <li><a href="{S}/concordia-lutheran/">Library</a></li>
    <li><a href="{S}/directory/">Congregations</a></li>
    <li><a href="{S}/seminary/">Seminary</a></li>
    <li><a href="{S}/publishing-house/">Publishing</a></li>
    <li><a href="{S}/history-and-archives/">About</a></li>
  </ul></nav>
</header>
"""

SUBSCRIBE = """
<section class="subscribe"><div class="wrap">
  <div><h2>Receive the daily devotion</h2><p>Each morning by text message. Free, and you can stop at any time.</p></div>
  <a class="button" href="https://mobile-text-alerts.com/clc">Subscribe</a>
</div></section>
"""

FOOTER = f"""
<footer class="site-footer"><div class="wrap">
  <div class="cols">
    <div><h3>Concordia Lutheran Conference</h3>
      <p>An organization of local congregations bound together in God-pleasing fellowship, in complete unity of faith and confession.</p>
      <p class="motto">&ldquo;Sanctify them through Thy truth: Thy word is truth.&rdquo; John 17:17</p></div>
    <div><h3>Read</h3><ul>
      <li><a href="{S}/category/devotions/">Daily Devotions</a></li>
      <li><a href="{S}/2016/05/02/morning-evening-prayer/">Morning &amp; Evening Prayer</a></li>
      <li><a href="{S}/concordia-lutheran/">The Concordia Lutheran</a></li>
      <li><a href="{S}/category/graebners-outlines/">Doctrinal Outlines</a></li></ul></div>
    <div><h3>Learn</h3><ul>
      <li><a href="{S}/doctrine-and-documents/">What We Believe</a></li>
      <li><a href="{S}/2010/02/20/constitution-of-the-concordia-lutheran-conference/">Constitution</a></li>
      <li><a href="{S}/history-and-archives/">History</a></li>
      <li><a href="{S}/seminary/">Seminary</a></li></ul></div>
    <div><h3>Connect</h3><ul>
      <li><a href="{S}/directory/">Find a Congregation</a></li>
      <li><a href="{S}/publishing-house/">Publishing House</a></li>
      <li><a href="https://www.facebook.com/concordialutheranconference">Facebook</a></li></ul></div>
  </div>
  <div class="legal">&copy; 2026 Concordia Lutheran Conference</div>
</div></footer>
</body>
</html>
"""

def option_a():
    return head("Option A: Today's Devotion first", 'Design mockup, Option A: "Today\'s Devotion" first. Not live. <a href="option-b.html">See Option B</a>') + f"""
<main>
<section class="devotion-band"><div class="wrap devotion">
  <p class="eyebrow">Today's Devotion</p>
  <p class="meta">Saturday, December 12 &middot; Second Sunday in Advent</p>
  <h1>Second Sunday in Advent &ndash; Saturday</h1>
  <blockquote>Surely, I come quickly. Amen. Even so, come, Lord Jesus.<cite>Revelation 22:20</cite></blockquote>
  <div class="ornament" aria-hidden="true"><span>&#10013;</span></div>
  <p class="lead" style="margin-top:1.5rem">When will the Lord Jesus come again in His glory to judge the world in righteousness according to His Word? On the Last Day. But when will that be? Jesus says: &ldquo;Of that day and hour knoweth no man, no, not the angels of heaven, but My Father only&rdquo; (Matthew 24:36). However, the Lord has also told us in the Scriptures that the Last Day is near&hellip;</p>
  <div class="actions">
    <a class="button" href="{S}/2026/12/12/second-sunday-in-advent-saturday/">Continue reading</a>
    <a class="button ghost" href="{S}/category/devotions/">Past devotions</a>
  </div>
  <p class="week">This week: <a href="{S}/2026/12/11/second-sunday-in-advent-friday/">Friday</a> &middot; <a href="{S}/2026/12/10/second-sunday-in-advent-thursday/">Thursday</a> &middot; <a href="{S}/2026/12/09/second-sunday-in-advent-wednesday/">Wednesday</a></p>
</div></section>

<section class="section"><div class="wrap">
  <div class="section-head"><p class="eyebrow">Welcome</p><h2>Who we are, what we teach, and where to find us</h2></div>
  <div class="three">
    <div class="door">
      <p class="eyebrow">New to the CLC</p>
      <h3>What We Believe</h3>
      <p>The CLC is not a church body in itself but a fellowship of congregations united in the full truth of God's Word and the Lutheran Confessions.</p>
      <ul>
        <li><a href="{S}/2010/02/20/a-brief-sketch-of-the-doctrinal-position-of-the-concordia-lutheran-conference/">A Brief Sketch of Our Doctrinal Position</a></li>
        <li><a href="{S}/2010/02/20/constitution-of-the-concordia-lutheran-conference/">Constitution of the Conference</a></li>
        <li><a href="{S}/2010/02/21/this-scriptural-position-we-still-hold/">This Scriptural Position We Still Hold</a></li>
      </ul>
      <a class="more" href="{S}/doctrine-and-documents/">All doctrinal documents</a>
    </div>
    <div class="door">
      <p class="eyebrow">For study</p>
      <h3>The Library</h3>
      <p>Seventy years of The Concordia Lutheran, Graebner's doctrinal outlines, essays and The Lutheran Hymnal.</p>
      <ul>
        <li><a href="{S}/2017/10/02/the-significance-of-luthers-ninety-five-theses-to-the-lutheran-reformation/">The significance of Luther&rsquo;s Ninety-five Theses</a><small>The Concordia Lutheran</small></li>
        <li><a href="{S}/category/graebners-outlines/">Outlines of Doctrinal Theology</a><small>185 chapters, as a book</small></li>
        <li><a href="{S}/category/the-lutheran-hymnal-tlh/">The Lutheran Hymnal</a><small>90 hymns with texts</small></li>
      </ul>
      <a class="more" href="{S}/concordia-lutheran/">Browse the library</a>
    </div>
    <div class="door">
      <p class="eyebrow">Visit</p>
      <h3>Our Congregations</h3>
      <p>Congregations and pastors of the Conference, with service times and addresses, plus the officers of the Conference.</p>
      <ul>
        <li><a href="{S}/2010/02/20/congregations-and-corporate-addresses/">Congregations and addresses</a></li>
        <li><a href="{S}/directory/">Officers for 2025/2026</a></li>
        <li><a href="{S}/seminary/">Concordia Seminary of the CLC</a></li>
      </ul>
      <a class="more" href="{S}/directory/">Find a congregation</a>
    </div>
  </div>
</div></section>
</main>
""" + SUBSCRIBE + FOOTER

def option_b():
    return head("Option B: Four equal doors", 'Design mockup, Option B: four equal entry points. Not live. <a href="option-a.html">See Option A</a>') + f"""
<main>
<section class="hero-b"><div class="wrap">
  <p class="eyebrow">Welcome to the Concordia Lutheran Conference</p>
  <h1>A fellowship of congregations united in the truth of God's Word</h1>
  <p>Not just &ldquo;conservative,&rdquo; not just &ldquo;confessional,&rdquo; but orthodox in both doctrine and practice.</p>
  <p class="verse">&ldquo;If ye continue in My word, then are ye My disciples indeed.&rdquo;<cite>John 8:31</cite></p>
</div></section>

<section class="section"><div class="wrap four">
  <article class="panel">
    <span class="num">I</span>
    <h2>Daily Devotion</h2>
    <p>A short reading from God's Word for every day of the church year.</p>
    <div class="feature">
      <div class="t">Second Sunday in Advent &ndash; Saturday</div>
      <div class="q">&ldquo;Surely, I come quickly. Amen. Even so, come, Lord Jesus.&rdquo; Revelation 22:20</div>
      <small>Saturday, December 12</small>
    </div>
    <div class="foot"><a class="button" href="{S}/2026/12/12/second-sunday-in-advent-saturday/">Read today's devotion</a><a class="more" href="{S}/category/devotions/">Past devotions</a></div>
  </article>
  <article class="panel">
    <span class="num">II</span>
    <h2>What We Believe</h2>
    <p>Our confession of faith, drawn from Holy Scripture and the Lutheran Confessions.</p>
    <ul>
      <li><a href="{S}/2010/02/20/a-brief-sketch-of-the-doctrinal-position-of-the-concordia-lutheran-conference/">A Brief Sketch of Our Doctrinal Position</a></li>
      <li><a href="{S}/2022/12/06/the-brief-statement-of-1932/">Brief Statement of 1932</a></li>
      <li><a href="{S}/2010/02/20/constitution-of-the-concordia-lutheran-conference/">Constitution of the Conference</a></li>
      <li><a href="{S}/2010/02/21/this-scriptural-position-we-still-hold/">This Scriptural Position We Still Hold</a></li>
    </ul>
    <div class="foot"><a class="button ghost" href="{S}/doctrine-and-documents/">Doctrine &amp; documents</a></div>
  </article>
  <article class="panel">
    <span class="num">III</span>
    <h2>The Library</h2>
    <p>Seventy years of writing for study and teaching.</p>
    <ul>
      <li><a href="{S}/concordia-lutheran/">The Concordia Lutheran</a>, issues from 1951 to today</li>
      <li><a href="{S}/category/graebners-outlines/">Outlines of Doctrinal Theology</a>, 185 chapters</li>
      <li><a href="{S}/category/the-lutheran-hymnal-tlh/">The Lutheran Hymnal</a>, 90 hymns</li>
      <li><a href="{S}/history-and-archives/">Essays and convention proceedings</a></li>
    </ul>
    <div class="foot"><a class="button ghost" href="{S}/concordia-lutheran/">Browse the library</a></div>
  </article>
  <article class="panel">
    <span class="num">IV</span>
    <h2>Find a Congregation</h2>
    <p>Worship with us. Our congregations, pastors and Conference officers.</p>
    <ul>
      <li><a href="{S}/2010/02/20/congregations-and-corporate-addresses/">Congregations and addresses</a></li>
      <li><a href="{S}/directory/">Conference officers 2025/2026</a></li>
      <li><a href="{S}/seminary/">Concordia Seminary</a></li>
      <li><a href="{S}/publishing-house/">Concordia Publishing House</a></li>
    </ul>
    <div class="foot"><a class="button ghost" href="{S}/directory/">Directory</a></div>
  </article>
</div></section>
</main>
""" + SUBSCRIBE + FOOTER

INDEX = """<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow"><title>CLC redesign mockups</title><link rel="stylesheet" href="style.css"></head>
<body><main class="section"><div class="wrap" style="max-width:40rem;text-align:center">
<p class="eyebrow">Concordia Lutheran Conference</p><h1 style="font-weight:500;margin:.5rem 0 1rem">Home page design options</h1>
<p>Two layouts in the same traditional style. Both use real content from the site.</p>
<p style="margin-top:1.5rem;display:flex;gap:1rem;justify-content:center;flex-wrap:wrap"><a class="button" href="option-a.html">Option A: Today's Devotion first</a><a class="button" href="option-b.html">Option B: Four equal doors</a></p>
</div></main></body></html>"""

open('option-a.html','w').write(option_a())
open('option-b.html','w').write(option_b())
open('index.html','w').write(INDEX)
