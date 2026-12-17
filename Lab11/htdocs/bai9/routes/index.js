var express = require("express");
var router = express.Router();

const mongoose = require("mongoose")
mongoose.connect("mongodb://127.0.0.1:27017/webnhom4");

const userSchema = new mongoose.Schema({
  name: String,
  age: Number
})
// tao model
const user = mongoose.model("user", userSchema)

/* Bai 6: GET home page - hien thi danh sach */
router.get("/", function (req, res, next) {
  const findUser = async () => {
    const userFind = await user.find();
    res.render("index", { ds: userFind });
  }
  findUser();
});

/* Bai 7: goi form them du lieu */
router.get("/form-add", function (req, res, next) {
  res.render("form-add", {});
});

// ham them du lieu
router.post("/add", async function (req, res, next) {
  await user.create(req.body)
  res.redirect("/");
});

/* Bai 8: xoa */
router.get("/form-delete/:id", async function (req, res, next) {
  await user.findByIdAndDelete(req.params.id);
  res.redirect("/");
});

/* Bai 9: goi form update */
router.get("/form-update/:id", function (req, res, next) {
  const findUser = async () => {
    const userFind = await user.findById(req.params.id);
    res.render("form-update", { user: userFind });
  }
  findUser();
});

// goi ham update o day
router.post("/update", async function (req, res, next) {
  await user.findByIdAndUpdate(req.body.id, req.body);
  res.redirect("/");
});

module.exports = router;